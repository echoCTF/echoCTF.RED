Manage the LLM providers that moderators can ask from the backend.
One entry is one model of one provider. Add an entry for each model you want to choose from.

These pages work only while `Enable LLM module` is on, in Settings, Configure. When you turn the module off, disable the `LLM Providers` menu item in Settings, MUI Menu.

The fields include:
1. `ID`: Unique record ID
2. `Name`: The name shown in the lists where a provider is chosen. It must be unique
3. `Type`: The API the provider speaks: OpenAI, Anthropic, or another service or local server that is compatible with one of them
4. `Base URL`: Address of the API. Empty uses the address of OpenAI or Anthropic. It is required for the compatible types. `/chat/completions` is added to it for OpenAI compatible, `/v1/messages` for Anthropic compatible
5. `API key`: The key of your account at the provider. It is shown only on the create and update form, not in this list. It can be empty for the compatible types
6. `Model`: The model name as the provider expects it
7. `Context tokens`: Context size of the model. A session that does not fit is judged in parts, with one request for each part and one for the verdict
8. `Max output tokens`: Longest answer. For a model that thinks first, the thinking counts too
9. `Timeout`: Seconds to wait for an answer, `0` waits with no limit
10. `Disable thinking`: Asks the model to answer without thinking first. It is sent with each request, nothing has to change on the server. The model has to support it, one that does not thinks anyway or gives an error. Claude Opus 5.5 and later, Sonnet 5.5 and later and Fable 5 and later give an error, for them use `{"output_config": {"effort": "low"}}` in `Parameters`
11. `Parameters`: JSON object with other fields to add to each request, for example `{"reasoning_effort": "low"}`. A field that the request already has, also one that `Disable thinking` adds, is replaced by the whole field here. `stream` cannot be turned on
12. `Prompt`: What the model is told to do with a session. It has to say when the verdict is agent, human or inconclusive, and what the reasoning is for. How the answer must look is added to it, with the names of these fields and the three verdicts. For a session that is judged in parts, what to do with a part and with the notes is added too
13. `Enabled`: Only enabled providers can be chosen. The sessions queued for a disabled one wait until it is enabled

The trash icon in the action column header deletes the currently filtered providers. It refuses when the filter matches all of them. The sessions queued for a deleted provider are no longer queued.
