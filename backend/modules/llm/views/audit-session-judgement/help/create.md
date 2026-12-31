Manage the answers of the LLM providers about the audit sessions and the merged sessions.
They are added by `audit/judge` and shown on the `LLM judgement` tab of each session. Changing or deleting one does not change the session.

These pages work only while `Enable LLM module` is on, in Settings, Configure. When you turn the module off, disable the `LLM Judgements` menu item in Settings, MUI Menu.

The fields include:
1. `Session ID`: The session that was judged. Empty for a merged session
2. `Merged session ID`: The merged session that was judged. Empty for a session
3. `Provider`: The name of the provider that was asked
4. `Model`: The model that was asked
5. `Verdict`: What the LLM answered: agent, human or inconclusive. Empty only when there is an error
6. `Reasoning`: Why the LLM gave the verdict
7. `Error`: Why there is no answer. Empty when there is one
8. `Duration`: Seconds the request to the provider took, or all the requests of a session that was judged in parts, without the time in the queue. Empty when it is not known

One of `Session ID` and `Merged session ID` is needed. `Verdict` and `Reasoning` are needed when there is no `Error`.
