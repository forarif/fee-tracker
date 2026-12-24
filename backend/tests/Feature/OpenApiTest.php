<?php

namespace Tests\Feature;

use App\Models\Payment;
use App\Models\ReminderDraft;
use App\Models\Student;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Routing\Route as LaravelRoute;
use Illuminate\Support\Facades\Queue;
use Illuminate\Support\Facades\Route;
use Symfony\Component\Yaml\Yaml;
use Tests\TestCase;

/**
 * Keeps docs/openapi.yaml in step with the code.
 */
class OpenApiTest extends TestCase
{
    use RefreshDatabase;

    public function test_every_api_route_is_documented_and_nothing_else(): void
    {
        $routes = collect(Route::getRoutes()->getRoutes())
            ->filter(fn (LaravelRoute $route) => str_starts_with($route->uri(), 'api/'))
            // PATCH does the same as PUT and is described there.
            ->flatMap(fn (LaravelRoute $route) => array_map(
                fn (string $method) => "{$method} /{$route->uri()}",
                array_diff($route->methods(), ['HEAD', 'PATCH']),
            ));

        $documented = collect($this->document()['paths'])
            ->filter(fn (array $path, string $uri) => str_starts_with($uri, '/api/'))
            ->flatMap(fn (array $path, string $uri) => array_map(
                fn (string $method) => strtoupper($method).' '.$uri,
                array_diff(array_keys($path), ['parameters']),
            ));

        $this->assertEqualsCanonicalizing($routes->all(), $documented->all());
    }

    public function test_the_answers_have_exactly_the_documented_fields(): void
    {
        Queue::fake();
        $student = Student::factory()->create(['total_fee_paise' => 100000]);
        $payment = Payment::factory()->for($student)->create(['amount_paise' => 1000]);
        $this->actingAs(User::factory()->admin()->create());

        $cancelled = $this->postJson("/api/payments/{$payment->id}/cancel", ['reason' => 'Entered twice'])->assertOk();
        $this->postJson("/api/students/{$student->id}/reminder-drafts", ['language' => 'en'])->assertAccepted();
        $this->assertModelExists(ReminderDraft::sole());

        $answers = [
            'User' => $this->getJson('/api/me')->json('data'),
            'Student' => $this->getJson("/api/students/{$student->id}")->json('data'),
            'Payment' => $cancelled->json('data'),
            'Cancellation' => $cancelled->json('data.cancellation'),
            'Dashboard' => $this->getJson('/api/dashboard')->json('data'),
            'ReminderDraft' => $this->getJson("/api/students/{$student->id}/reminder-draft")->json('data'),
        ];

        foreach ($answers as $name => $answer) {
            $schema = $this->document()['components']['schemas'][$name];
            $this->assertEqualsCanonicalizing(array_keys($schema['properties']), array_keys($answer), $name);
            $this->assertEqualsCanonicalizing(array_keys($schema['properties']), $schema['required'], $name);
        }
    }

    /**
     * @return array{paths: array<string, array<string, mixed>>, components: array{schemas: array<string, array{properties: array<string, mixed>, required: list<string>}>}}
     */
    private function document(): array
    {
        return Yaml::parseFile(base_path('../docs/openapi.yaml'));
    }
}
