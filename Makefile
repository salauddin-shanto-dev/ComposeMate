.DEFAULT_GOAL := help

NVM_BIN := $(shell if ! command -v npm >/dev/null 2>&1 && [ -s "$$HOME/.nvm/nvm.sh" ]; then bash -c '. "$$HOME/.nvm/nvm.sh" && dirname "$$(command -v npm)"'; fi)
ifneq ($(NVM_BIN),)
export PATH := $(NVM_BIN):$(PATH)
endif

.PHONY: help setup dev backend frontend test check

help: ## List available commands
	@printf "ComposeMate — Available Make Targets\n\n"
	@awk 'BEGIN {FS = ":.*## "} /^[a-zA-Z0-9_-]+:.*## / {printf "  \033[36m%-12s\033[0m %s\n", $$1, $$2}' $(MAKEFILE_LIST)

setup: ## Install backend & frontend dependencies and initialize .env files
	@echo "==> Installing backend dependencies..."
	cd backend && composer install
	@if [ ! -f backend/.env ] && [ -f backend/.env.example ]; then \
		cp backend/.env.example backend/.env; \
		echo "==> Created backend/.env from backend/.env.example"; \
	fi
	@if [ -f backend/.env ] && grep -q '^APP_KEY=$$' backend/.env; then \
		echo "==> Generating Laravel application key..."; \
		cd backend && php artisan key:generate; \
	fi
	@echo "==> Installing frontend dependencies..."
	cd frontend && npm install
	@if [ ! -f frontend/.env ] && [ -f frontend/.env.example ]; then \
		cp frontend/.env.example frontend/.env; \
		echo "==> Created frontend/.env from frontend/.env.example"; \
	fi
	@echo "==> Setup complete. Remember to set LLM_API_KEY in backend/.env before live testing."

dev: ## Start Laravel API (127.0.0.1:8000) and Vite (localhost:5173) concurrently
	@sh -c ' \
		cleanup() { \
			trap - INT TERM; \
			[ -n "$${BACKEND_PID:-}" ] && kill -TERM "$$BACKEND_PID" 2>/dev/null || true; \
			[ -n "$${FRONTEND_PID:-}" ] && kill -TERM "$$FRONTEND_PID" 2>/dev/null || true; \
			[ -n "$${BACKEND_PID:-}" ] && pkill -TERM -P "$$BACKEND_PID" 2>/dev/null || true; \
			[ -n "$${FRONTEND_PID:-}" ] && pkill -TERM -P "$$FRONTEND_PID" 2>/dev/null || true; \
			wait 2>/dev/null || true; \
		}; \
		trap cleanup INT TERM; \
		(cd backend && exec php artisan serve --host=127.0.0.1 --port=8000) & \
		BACKEND_PID=$$!; \
		(cd frontend && exec npm run dev -- --host localhost --port 5173) & \
		FRONTEND_PID=$$!; \
		wait \
	'

backend: ## Start Laravel API server on 127.0.0.1:8000
	cd backend && php artisan serve --host=127.0.0.1 --port=8000

frontend: ## Start Vite dev server on localhost:5173
	cd frontend && npm run dev -- --host localhost --port 5173

test: ## Run Pest test suite in backend/
	cd backend && ./vendor/bin/pest

check: ## Run Pest tests, frontend TypeScript check, and Vite production build
	cd backend && ./vendor/bin/pest
	cd frontend && npx tsc --noEmit
	cd frontend && npm run build
