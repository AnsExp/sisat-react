<?php

namespace App\Console\Commands;

use Illuminate\Console\GeneratorCommand;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;
use Symfony\Component\Console\Attribute\AsCommand;

/**
 * Generates a service class in app/Http/Services with the store, update and
 * destroy methods, following the structure of CompanyService.
 *
 * Without --model the methods receive a generic Eloquent model, and without
 * --request they receive the default Illuminate request.
 */
#[AsCommand(name: 'make:service')]
class MakeServiceCommand extends GeneratorCommand
{
    /**
     * The name and signature of the console command.
     *
     * @var string
     */
    protected $signature = 'make:service
                    {name? : The name of the service (defaults to <Model>Service)}
                    {--m|model= : The model that owns the service}
                    {--r|request= : The form request (in app/Http/Requests) received by store and update}
                    {--f|force : Create the class even if the service already exists}';

    /**
     * The console command description.
     *
     * @var string
     */
    protected $description = 'Create a new service class with store, update and destroy methods';

    /**
     * The type of class being generated.
     *
     * @var string
     */
    protected $type = 'Service';

    /**
     * Execute the console command.
     */
    public function handle(): int
    {
        if (blank($this->argument('name')) && blank($this->option('model'))) {
            $this->components->error('Give the service name or the --model option.');

            return self::FAILURE;
        }

        if (filled($this->option('model')) && ! class_exists($this->modelClass())) {
            $this->components->error("Model [{$this->modelClass()}] does not exist.");

            return self::FAILURE;
        }

        if (filled($this->option('request')) && ! class_exists($this->requestClass())) {
            $this->components->error("Request [{$this->requestClass()}] does not exist.");

            return self::FAILURE;
        }

        return parent::handle() === false ? self::FAILURE : self::SUCCESS;
    }

    /**
     * Get the stub file for the generator.
     */
    protected function getStub(): string
    {
        return filled($this->option('model'))
            ? $this->resolveStubPath('/stubs/service.model.stub')
            : $this->resolveStubPath('/stubs/service.stub');
    }

    /**
     * Get the default namespace for the class.
     *
     * @param  string  $rootNamespace
     */
    protected function getDefaultNamespace($rootNamespace): string
    {
        return $rootNamespace.'\Http\Services';
    }

    /**
     * Get the desired class name, falling back to <Model>Service.
     */
    protected function getNameInput(): string
    {
        $name = trim((string) $this->argument('name'));

        if ($name !== '') {
            return $name;
        }

        return class_basename($this->modelClass()).'Service';
    }

    /**
     * Build the class with the given name, replacing the model and request
     * placeholders.
     *
     * @param  string  $name
     */
    protected function buildClass($name): string
    {
        $modelClass = filled($this->option('model')) ? $this->modelClass() : Model::class;
        $requestClass = $this->requestClass();
        $model = class_basename($modelClass);

        $imports = collect([$modelClass, $requestClass, DB::class])
            ->unique()
            ->sort()
            ->map(fn (string $class): string => "use {$class};")
            ->implode("\n");

        return str_replace(
            ['{{ imports }}', '{{ model }}', '{{ modelVariable }}', '{{ request }}'],
            [$imports, $model, Str::camel($model), class_basename($requestClass)],
            parent::buildClass($name),
        );
    }

    /**
     * The fully qualified class of the --model option.
     */
    private function modelClass(): string
    {
        return $this->qualifyModel((string) $this->option('model'));
    }

    /**
     * The fully qualified class of the --request option, or the default
     * Illuminate request when it is not given.
     */
    private function requestClass(): string
    {
        $request = trim((string) $this->option('request'));

        if ($request === '') {
            return Request::class;
        }

        $request = ltrim(str_replace('/', '\\', $request), '\\');
        $requestsNamespace = $this->rootNamespace().'Http\\Requests\\';

        return Str::startsWith($request, $this->rootNamespace())
            ? $request
            : $requestsNamespace.$request;
    }

    /**
     * Resolve the fully-qualified path to the stub.
     */
    private function resolveStubPath(string $stub): string
    {
        return $this->laravel->basePath(trim($stub, '/'));
    }
}
