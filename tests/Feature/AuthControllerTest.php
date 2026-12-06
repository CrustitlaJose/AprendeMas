<?php

namespace Tests\Feature;

use App\Models\Usuario;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Hash;
use Tests\TestCase;

class AuthControllerTest extends TestCase
{
    use RefreshDatabase;

    public function test_coordinator_login_redirects_to_coordinator_page(): void
    {
        $usuario = Usuario::create([
            'correo' => 'coordinador@example.com',
            'contrasena_hash' => Hash::make('password'),
            'rol' => 'Coordinador',
            'estado' => 'Activo',
        ]);

        $response = $this->post('/login', [
            'identificador' => 'coordinador@example.com',
            'password' => 'password',
        ]);

        $response->assertRedirect(route('coordinador'));
        $this->assertAuthenticatedAs($usuario);
        $this->get(route('coordinador'))->assertOk();
    }

    public function test_inactive_account_login_returns_to_the_form_with_a_readable_message(): void
    {
        $this->crearUsuario('inactivo@example.com', 'Inactivo');

        $this->from('/login')
            ->post('/login', ['identificador' => 'inactivo@example.com', 'password' => 'password'])
            ->assertRedirect('/login')
            ->assertSessionHasErrors(['identificador' => 'La cuenta está inactiva.']);

        $this->assertGuest();
    }

    public function test_inactive_account_message_is_visible_on_the_login_page(): void
    {
        $this->crearUsuario('inactivo@example.com', 'Inactivo');

        $this->followingRedirects()
            ->from('/login')
            ->post('/login', ['identificador' => 'inactivo@example.com', 'password' => 'password'])
            ->assertOk()
            ->assertSee('La cuenta está inactiva.');
    }

    public function test_wrong_password_returns_to_the_form_with_a_readable_message(): void
    {
        $this->crearUsuario('activo@example.com', 'Activo');

        $this->from('/login')
            ->post('/login', ['identificador' => 'activo@example.com', 'password' => 'incorrecta'])
            ->assertRedirect('/login')
            ->assertSessionHasErrors(['identificador' => 'Las credenciales son incorrectas.']);

        $this->assertGuest();
    }

    public function test_unknown_identifier_returns_to_the_form_with_a_readable_message(): void
    {
        $this->from('/login')
            ->post('/login', ['identificador' => 'no-existe', 'password' => 'password'])
            ->assertRedirect('/login')
            ->assertSessionHasErrors(['identificador' => 'El usuario no existe o el identificador es inválido.']);
    }

    public function test_empty_login_fields_show_messages_in_spanish(): void
    {
        $this->from('/login')
            ->post('/login', [])
            ->assertRedirect('/login')
            ->assertSessionHasErrors([
                'identificador' => 'Ingresa tu número de control o usuario.',
                'password' => 'Ingresa tu contraseña.',
            ]);
    }

    public function test_api_clients_still_receive_json_when_login_fails(): void
    {
        $this->crearUsuario('inactivo@example.com', 'Inactivo');

        $this->postJson('/login', ['identificador' => 'inactivo@example.com', 'password' => 'password'])
            ->assertStatus(403)
            ->assertJson(['message' => 'La cuenta está inactiva.']);

        $this->postJson('/login', ['identificador' => 'inactivo@example.com', 'password' => 'incorrecta'])
            ->assertStatus(401)
            ->assertJson(['message' => 'Las credenciales son incorrectas.']);
    }

    private function crearUsuario(string $correo, string $estado): Usuario
    {
        return Usuario::create([
            'correo' => $correo,
            'contrasena_hash' => Hash::make('password'),
            'rol' => 'Alumno',
            'estado' => $estado,
        ]);
    }
}
