<?php

namespace Tests\Feature;

use App\Models\ItemCatalogo;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Laravel\Sanctum\Sanctum;
use PHPUnit\Framework\Attributes\DataProvider;
use Tests\TestCase;

class ItemCatalogoControllerTest extends TestCase
{
    use RefreshDatabase;

    private function createItem(string $nombre, string $tipo): ItemCatalogo
    {
        return ItemCatalogo::create([
            'nombre' => $nombre,
            'tipo' => $tipo,
            'precio' => 5.00,
            'activo' => true,
        ]);
    }

    /**
     * @return array<string, array{0: string, 1: string}>
     */
    public static function rutasDelCatalogo(): array
    {
        return [
            'index' => ['getJson', '/api/catalogo?key=all'],
            ...self::rutasDeEscritura(),
        ];
    }

    /**
     * @return array<string, array{0: string, 1: string}>
     */
    public static function rutasDeEscritura(): array
    {
        return [
            'store' => ['postJson', '/api/catalogo'],
            'update' => ['putJson', '/api/catalogo/{item}'],
            'destroy' => ['deleteJson', '/api/catalogo/{item}'],
        ];
    }

    #[DataProvider('rutasDelCatalogo')]
    public function test_unauthenticated_request_gets_401(string $method, string $uri): void
    {
        $item = $this->createItem('Glucosa', 'examen');

        $this->{$method}(str_replace('{item}', (string) $item->id, $uri), ['nombre' => 'Cambiado', 'tipo' => 'examen', 'precio' => 1])
            ->assertUnauthorized();

        $this->assertDatabaseHas('items_catalogo', ['id' => $item->id, 'nombre' => 'Glucosa']);
        $this->assertDatabaseCount('items_catalogo', 1);
    }

    #[DataProvider('rutasDeEscritura')]
    public function test_user_without_permissions_gets_403_on_writes(string $method, string $uri): void
    {
        $item = $this->createItem('Glucosa', 'examen');
        Sanctum::actingAs(User::factory()->create());

        $this->{$method}(str_replace('{item}', (string) $item->id, $uri), ['nombre' => 'Cambiado', 'tipo' => 'examen', 'precio' => 1])
            ->assertForbidden();

        $this->assertDatabaseHas('items_catalogo', ['id' => $item->id, 'nombre' => 'Glucosa']);
        $this->assertDatabaseCount('items_catalogo', 1);
    }

    public function test_authenticated_user_without_permissions_can_list_the_catalog(): void
    {
        $this->createItem('Glucosa', 'examen');
        Sanctum::actingAs(User::factory()->create());

        $this->getJson('/api/catalogo?key=all')->assertOk();
    }

    public function test_exams_create_permission_creates_exams_but_not_profiles(): void
    {
        Sanctum::actingAs($this->createUserWithPermissions(['exams.create']));

        $this->postJson('/api/catalogo', ['nombre' => 'Glucosa', 'tipo' => 'examen', 'precio' => 5])
            ->assertCreated();

        $this->postJson('/api/catalogo', ['nombre' => 'Perfil Lipídico', 'tipo' => 'perfil', 'precio' => 20, 'examenes_ids' => []])
            ->assertForbidden();

        $this->assertDatabaseHas('items_catalogo', ['nombre' => 'Glucosa']);
        $this->assertDatabaseMissing('items_catalogo', ['nombre' => 'Perfil Lipídico']);
    }

    public function test_profiles_delete_permission_deletes_profiles_but_not_exams(): void
    {
        $examen = $this->createItem('Glucosa', 'examen');
        $perfil = $this->createItem('Perfil Lipídico', 'perfil');
        Sanctum::actingAs($this->createUserWithPermissions(['profiles.delete']));

        $this->deleteJson("/api/catalogo/{$examen->id}")->assertForbidden();
        $this->deleteJson("/api/catalogo/{$perfil->id}")->assertOk();

        $this->assertModelExists($examen);
        $this->assertModelMissing($perfil);
    }
}
