# Architecture

## Conventions

- declare(strict_types=1) in every PHP file.
- Every concrete class final.
- Local variables and parameters snake_case, methods camelCase, properties as the framework requires.
- Enums TitleCase cases, snake_case backed values, suffix Enum.
- Strict equality only.
- No env() outside config/.
- Model::query() and relationships over DB::.
- Store UTC.
- Typed exceptions extend App\Shared\Core\Problems\ProblemException with static factories.
- PHPDoc only for analyser types and array shapes.
- Zero inline comments.
- Exceptions: tests/TestCase.php stays abstract because Pest extends it. App\Shared\Core\Problems\ProblemType keeps its name and is not in an Enums folder.

## Vertical slices

- Restate acceptance criteria as testable checks before writing code.
- Architecture: vertical-slice modular monolith in Feature-Action style. Every domain class lives in app/Features/<Feature>/. Cross-cutting kernel code lives in app/Shared/. app/Shared never imports App\Features.
- Forbidden global folders (StructureTest fails if they hold PHP): app/Models, app/Http/Controllers, app/Services, app/Repositories, app/Actions, app/Jobs, app/Policies. Generate with php artisan make:<type> --no-interaction, then move the file into the feature and fix its namespace.
- Allowed feature sub-folders, create only what is needed: Actions, Actions/Engines, Http/Controllers, Http/Requests, Http/Middleware, Http/routes.php, Api/{Controllers,Requests,Resources,Middleware}, Api/routes.php, Contracts, DTOs, Enums, Events, Exceptions, Jobs, Listeners, Mail, Notifications, Console, Models, Models/Queries, Policies, Providers, Support, Views, Tests/{Feature,Unit,Support}. Namespaces mirror paths exactly.
- Place every responsibility in its layer:
  - Entry point: final invokable controller in Http/Controllers (Inertia pages, Blade pages and forms) or Api/Controllers (JSON). Only __invoke is public. It injects the Action into __invoke, calls execute with the actor and the request DTO, and returns Inertia::render, a view, a redirect, or a resource. No logic.
  - Routes: Http/routes.php (web) registered from the feature provider boot() through App\Shared\Http\WebRouteGroup (web middleware), Api/routes.php through App\Shared\Http\ApiRouteGroup (prefix api/v1, api middleware). routes/web.php stays empty of feature routes. Route names <feature>.<resource>.<verb>, numeric ids constrained with whereNumber, every route named.
  - Validation: Form Request in Http/Requests or Api/Requests with array rules and a toData() method that returns the input DTO. Validation never lives in controllers or Actions.
  - Authorization: Actions carry #[RequiresAbility('<feature>.<ability>')] and authorize first through Support/<Feature>Authorizer, which calls Gate::forUser($actor) and throws ForbiddenException on deny. Ability names are constants on Policies/<Feature>Access. Policies registered with $gate->policy in the feature provider boot().
  - Business logic: Actions only. Name <Verb><Noun>Action. Shape: final readonly class, dependencies as private promoted constructor properties, exactly one public method execute(<Input>Data $input) or execute(ActorData $actor, <Input>Data $input) once actors exist, with a PHPDoc summary and @throws. Writes run in one $this->database->transaction() on an injected Illuminate\Database\ConnectionInterface. Events dispatch after commit. Time comes from the injected App\Shared\Core\Clock. No app(), resolve(), config(), now(), or domain facades inside Actions. Another feature's write goes through that feature's public Action inside the caller's transaction.
  - Pure calculation: Actions/Engines, final readonly, one public execute(Input): Result. No DB, facades, Carbon, Clock, Str, time, or random functions. Integer minor units, never floats.
  - Persistence: Eloquent models in Models/ with casts() method, fillable allowlist, relationships within the feature only. Read-side queries in Models/Queries return final readonly DTOs. A Contracts/<Name> interface exists only at a feature boundary, implemented as Models/Queries/Eloquent<Name> and bound in the feature provider register(). No repository layer. Migrations, factories (final, with states), and seeders stay central in database/. Polymorphic types registered with Relation::enforceMorphMap in the owning feature provider boot().
  - DTOs: final readonly classes in DTOs/ with promoted public properties and list<...> PHPDoc. No Spatie Data.
  - Presentation: Inertia React TypeScript pages in resources/js/Pages/<Feature>/, rendered as Inertia::render('<Feature>/<Page>') with props built from DTOs, shared page parts in resources/js/Components, prop types in resources/js/types. No inline style attributes and no dangerouslySetInnerHTML under the nonce CSP. Blade views, where a page stays Blade, live in the feature's Views/ folder, loaded in the provider boot() with loadViewsFrom(__DIR__.'/../Views', '<feature-kebab>') and referenced as view('<feature-kebab>::<view>'). Shared UI goes in resources/views/components as anonymous Blade components. Tailwind 4 auto-detects app/Features views. JSON responses use API Resources in Api/Resources with exact allowlisted keys.
  - Providers: app/Features/<Feature>/Providers/<Feature>FeatureProvider.php, final, listed in bootstrap/providers.php (StructureTest enforces). Bindings in register(). Policies, routes, views, commands, listeners, morph map in boot().
  - Events past tense implementing ShouldDispatchAfterCommit. Listeners implement ShouldQueue. Jobs suffixed Job.
- Cross-feature calls follow tests/Architecture/FeatureMap.php only. Allowed target namespaces: Actions, Contracts, DTOs, Enums, Events, Exceptions of a listed dependency. Never Http, Api, Listeners, Models, Policies, Providers of another feature. No cross-feature Eloquent relations, hold ids. A new edge needs user approval.
- Search for existing units, helpers, and patterns before writing new ones. Copy the nearest sibling's shape, not its domain logic. Reuse them.
- Use project skills whenever their purpose matches. Hard constraints win over skill instructions.

