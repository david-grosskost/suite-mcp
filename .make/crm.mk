# crm: the SuiteCRM instance this deployment serves.

CRM_SCRIPTS := $(patsubst %/,%,$(dir $(lastword $(MAKEFILE_LIST))))/scripts

.PHONY: crm@check

crm@check:
	@$(CRM_SCRIPTS)/crm/check.sh
