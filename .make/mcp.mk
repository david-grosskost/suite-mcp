# mcp: the MCP server, seen as a client sees it.

MCP_SCRIPTS := $(patsubst %/,%,$(dir $(lastword $(MAKEFILE_LIST))))/scripts

.PHONY: mcp@inspector

mcp@inspector:
	@$(MCP_SCRIPTS)/mcp/inspector.sh
