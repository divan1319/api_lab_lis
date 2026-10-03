<?php

namespace Tests\Feature;

use App\Models\EstructuraExamen;
use App\Models\ItemCatalogo;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Laravel\Sanctum\Sanctum;
use PHPUnit\Framework\Attributes\DataProvider;
use Tests\TestCase;

class CatalogoTreeControllerTest extends TestCase
{
    use RefreshDatabase;

    private const PAYLOAD_NODO = ['nombre' => 'Glucosa Basal', 'tipo' => 'parametro'];

    private EstructuraExamen $nodo;

    protected function setUp(): void
    {
        parent::setUp();

        $examen = ItemCatalogo::create(['nombre' => 'Glucosa', 'tipo' => 'examen', 'precio' => 5.00, 'activo' => true]);

        $this->nodo = EstructuraExamen::create([
            'examen_id' => $examen->id,
            'nombre' => 'Glucosa en Suero',
            'tipo' => 'parametro',
            'orden' => 1,
        ]);
    }

    private function resolverUri(string $uri): string
    {
        return str_replace(
            ['{examen}', '{nodo}'],
            [(string) $this->nodo->examen_id, (string) $this->nodo->id],
            $uri
        );
    }

    /**
     * @return array<string, array{0: string, 1: string, 2: string}>
     */
    public static function rutasConSuPermiso(): array
    {
        return [
            'store' => ['postJson', '/api/catalogo/{examen}/estructura', 'nodes.create'],
            'update' => ['putJson', '/api/catalogo/{examen}/estructura/{nodo}', 'nodes.edit'],
            'deleteNode' => ['deleteJson', '/api/catalogo/nodos/{nodo}', 'nodes.delete'],
        ];
    }

    /**
     * @return array<string, array{0: string, 1: string}>
     */
    public static function rutasDeEscritura(): array
    {
        return array_map(fn (array $ruta): array => array_slice($ruta, 0, 2), self::rutasConSuPermiso());
    }

    public function test_unauthenticated_request_gets_401_when_reading_the_structure(): void
    {
        $this->getJson($this->resolverUri('/api/catalogo/{examen}/estructura'))->assertUnauthorized();
    }

    #[DataProvider('rutasDeEscritura')]
    public function test_unauthenticated_request_gets_401_on_writes(string $method, string $uri): void
    {
        $this->{$method}($this->resolverUri($uri), self::PAYLOAD_NODO)->assertUnauthorized();

        $this->assertDatabaseHas('estructura_examen', ['id' => $this->nodo->id, 'nombre' => 'Glucosa en Suero']);
        $this->assertDatabaseCount('estructura_examen', 1);
    }

    #[DataProvider('rutasDeEscritura')]
    public function test_user_without_permissions_gets_403_on_writes(string $method, string $uri): void
    {
        Sanctum::actingAs(User::factory()->create());

        $this->{$method}($this->resolverUri($uri), self::PAYLOAD_NODO)->assertForbidden();

        $this->assertDatabaseHas('estructura_examen', ['id' => $this->nodo->id, 'nombre' => 'Glucosa en Suero']);
        $this->assertDatabaseCount('estructura_examen', 1);
    }

    #[DataProvider('rutasConSuPermiso')]
    public function test_user_with_the_node_permission_can_write(string $method, string $uri, string $permiso): void
    {
        Sanctum::actingAs($this->createUserWithPermissions([$permiso]));

        $this->{$method}($this->resolverUri($uri), self::PAYLOAD_NODO)->assertOk();
    }

    public function test_authenticated_user_without_permissions_can_read_the_structure(): void
    {
        Sanctum::actingAs(User::factory()->create());

        $this->getJson($this->resolverUri('/api/catalogo/{examen}/estructura'))->assertOk();
    }
}
