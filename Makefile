DC = docker compose
RUN = $(DC) run --rm php85

.PHONY: build composer rector test phpstan docblocks ci

build:
	$(DC) build

composer:
	$(RUN) composer install

test:
	$(RUN) composer test-unit && $(RUN) composer test-integration

rector:
	$(RUN) composer rector

phpstan:
	$(RUN) composer phpstan

# Regenerates the docblocks and shapes of the RealWorld fixtures, CI fails when they are out of date
docblocks:
	$(RUN) php Tests/Integration/RealWorld/Bootstrap/generate-docblocks.php

ci: composer rector phpstan test
