<?php

declare(strict_types=1);

namespace App\Http\Controllers\Api;

use App\Actions\Copilot\AskCopilotAction;
use App\Actions\Copilot\GetDailyBriefAction;
use App\Actions\Copilot\ListPartyBalancesAction;
use App\Actions\Copilot\RunSalesAnalyticsAction;
use App\Actions\Copilot\SearchHelpAction;
use App\Actions\Copilot\TranscribeCopilotAction;
use App\DTOs\Copilot\AskCopilotDTO;
use App\DTOs\Copilot\DailyBriefQueryDTO;
use App\DTOs\Copilot\PartyBalancesQueryDTO;
use App\DTOs\Copilot\SalesAnalyticsQueryDTO;
use App\DTOs\Copilot\TranscribeCopilotDTO;
use App\DTOs\Reports\ReportFilterDTO;
use App\Http\Controllers\Controller;
use App\Http\Requests\AskCopilotRequest;
use App\Http\Requests\CopilotDailyBriefRequest;
use App\Http\Requests\CopilotHelpRequest;
use App\Http\Requests\CopilotPartyBalancesRequest;
use App\Http\Requests\CopilotSalesAnalyticsRequest;
use App\Http\Requests\TranscribeCopilotRequest;
use App\Models\User;
use App\Services\Entitlements\PlanEnforcer;
use App\Support\ActiveStore;
use App\Support\TenantClock;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\UploadedFile;

/** ERP Copilot (experimental, local): ask a question about this shop's data. */
final class CopilotController extends Controller
{
    public function __construct(
        private readonly AskCopilotAction $askCopilotAction,
        private readonly RunSalesAnalyticsAction $runSalesAnalyticsAction,
        private readonly TranscribeCopilotAction $transcribeCopilotAction,
        private readonly ListPartyBalancesAction $listPartyBalancesAction,
        private readonly GetDailyBriefAction $getDailyBriefAction,
        private readonly TenantClock $tenantClock,
    ) {}

    public function ask(AskCopilotRequest $request, PlanEnforcer $plan): JsonResponse
    {
        $dto = AskCopilotDTO::fromArray([
            ...$request->validated(),
            'erp_token' => (string) $request->bearerToken(),
            'tenant_id' => (string) tenant()?->getTenantKey(),
            'store_id' => $request->header('X-Store-Id'),
            'user_id' => $request->user()?->getAuthIdentifier(),
            'drafts' => $request->allowedDrafts($plan),
        ]);

        return response()->json(['success' => true, 'data' => $this->askCopilotAction->execute($dto)]);
    }

    /** Voice input: the recorded question as text, for the user to review before asking. */
    public function transcribe(TranscribeCopilotRequest $request): JsonResponse
    {
        $audio = $request->file('audio');
        abort_unless($audio instanceof UploadedFile, 422);

        $dto = TranscribeCopilotDTO::fromUpload(
            (string) $audio->get(),
            (string) $audio->getMimeType(),
            (string) tenant()?->getTenantKey(),
            $request->user()?->getAuthIdentifier(),
        );

        return response()->json(['success' => true, 'data' => $this->transcribeCopilotAction->execute($dto)]);
    }

    /** Analytics layer: one aggregate query over sales lines, same scope and period rules as the reports. */
    public function salesAnalytics(CopilotSalesAnalyticsRequest $request, ActiveStore $activeStore): JsonResponse
    {
        $period = ReportFilterDTO::fromArray(
            $request->safe()->only(['period', 'preset', 'from', 'to', 'from_date', 'to_date']),
            $activeStore->readFilter($request),
            $this->tenantClock->businessNow(),
        );

        return response()->json([
            'success' => true,
            'data' => $this->runSalesAnalyticsAction->execute(SalesAnalyticsQueryDTO::fromArray($request->validated(), $period)),
        ]);
    }

    /** The morning brief shown when the assistant opens. Costs nothing: no model is called. */
    public function brief(CopilotDailyBriefRequest $request, ActiveStore $activeStore): JsonResponse
    {
        $dto = DailyBriefQueryDTO::fromArray([
            'today' => $this->tenantClock->businessDate(),
            'store_id' => $activeStore->readFilter($request),
            'can_see_stock' => $request->canSeeStock(),
        ]);

        return response()->json(['success' => true, 'data' => $this->getDailyBriefAction->execute($dto)]);
    }

    /** How to do something in the system, from the help centre's own articles. */
    public function help(CopilotHelpRequest $request, SearchHelpAction $searchHelp): JsonResponse
    {
        $locale = (string) ($request->validated('locale') ?? 'ar');

        return response()->json(['success' => true, 'data' => $searchHelp->execute((string) $request->validated('q'), $locale)]);
    }

    /** Who owes whom: customers or suppliers with an open balance in one explicit direction. */
    public function balances(CopilotPartyBalancesRequest $request): JsonResponse
    {
        $user = $request->user();
        abort_unless($user instanceof User, 401);
        $dto = PartyBalancesQueryDTO::fromArray($request->validated(), ActiveStore::readableIds($user));

        return response()->json([
            'success' => true,
            'data' => $this->listPartyBalancesAction->execute($dto),
        ]);
    }
}
