// The assistant's follow-ups: which earlier turns are sent back with the next question.
import { test } from 'node:test';
import assert from 'node:assert/strict';
import { copilotHistory } from '../../resources/js/helpers/copilotHistory.js';

const user = { role: 'user', text: 'x' };
const reply = (n) => ({ role: 'assistant', context: n && { question: `q${n}`, answer: `a${n}`, names: {} } });

test('sends the last two turns, oldest first', () => {
    const sent = copilotHistory([user, reply(1), user, reply(2), user, reply(3), user]);
    assert.deepEqual(
        sent.map((turn) => turn.question),
        ['q2', 'q3']
    );
});

test('does not build on an error or an unverified answer, nor skip over it', () => {
    assert.deepEqual(copilotHistory([user, reply(1), user, reply(null), user]), []);
    assert.deepEqual(copilotHistory([user]), []);
});
