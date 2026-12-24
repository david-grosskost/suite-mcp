# db: the SQLite database (people and tokens), in the data volume.

DB_SCRIPTS := $(patsubst %/,%,$(dir $(lastword $(MAKEFILE_LIST))))/scripts

.PHONY: db@migrate db@fresh

db@migrate:
	@$(DB_SCRIPTS)/db/migrate.sh

db@fresh:
	@$(DB_SCRIPTS)/db/fresh.sh
