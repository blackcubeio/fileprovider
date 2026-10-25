.PHONY: test test-unit install clean

# Unit/Integration tests (Codeception - no server)
test-unit:
	@echo "Running unit tests (Integration, Local, Provider)..."
	vendor/bin/codecept run Integration
	vendor/bin/codecept run Local
	vendor/bin/codecept run Provider

# All tests
test: test-unit

# Install dependencies
install:
	composer install

# Clean test artifacts
clean:
	rm -rf tests/_output/*
