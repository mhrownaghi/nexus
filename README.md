# OpenCode Chabokan Configuration

This repository contains an OpenCode configuration for using Chabokan AI's OpenAI-compatible API with the `openai/gpt-6-luna` model.

## Requirements

- [OpenCode](https://opencode.ai/)
- A Chabokan AI API key

## Setup

1. Make this configuration available to OpenCode as `opencode.json` (for example, by cloning this repository into your project).
2. Set the `CHABOKAN_AI_API_KEY` environment variable to your API key. Keep the key private and do not commit it to this repository.
3. Start OpenCode in the directory using this configuration.

The configuration reads the key from the environment and sends API requests to `https://ai.chabokan.net/v1`.

## Configuration notes

- The default and small model are both `chabokan/openai/gpt-6-luna`.
- The configured context limit is 128,000 tokens.
- Sharing is disabled.
- Tool permissions default to asking for approval; access to external directories is denied.

To use another model or change permissions, edit `opencode.json` and consult the [OpenCode configuration documentation](https://opencode.ai/docs/config/).
