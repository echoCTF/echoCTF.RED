Manage the answers of the LLM providers about the audit sessions and the merged sessions.
They are added by `audit/judge` and shown on the `LLM judgement` tab of each session. Changing or deleting one does not change the session.

These pages work only while `Enable LLM module` is on, in Settings, Configure. When you turn the module off, disable the `LLM Judgements` menu item in Settings, MUI Menu.

The fields include:
1. `ID`: Unique record ID
2. `Session ID`: The session that was judged. Empty for a merged session
3. `Merged session ID`: The merged session that was judged. Empty for a session
4. `Provider`: The name of the provider that was asked
5. `Model`: The model that was asked
6. `Verdict`: What the LLM answered: agent, human or inconclusive. `failed` when there is no answer, its reason is in `Error`
7. `Reasoning`: Why the LLM gave the verdict
8. `Error`: Why there is no answer. Empty when there is one
9. `Duration`: Seconds the request to the provider took, or all the requests of a session that was judged in parts, also when it failed, without the time in the queue, and the duration on hover. `0` when nothing was sent. Empty when it is not known, as for the judgements saved before it was measured. The filter takes `=`, `<>`, `>`, `<`, `>=` and `<=`, for example `>60`
10. `Created At`: When the answer was saved

`Session ID` and `Merged session ID` link to the page of the session.

The trash icon in the action column header deletes the currently filtered judgements. It refuses when the filter matches all of them.
