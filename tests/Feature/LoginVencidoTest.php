<?php

namespace Tests\Feature;

use App\Models\User;
use Tests\TestCase;

class LoginVencidoTest extends TestCase
{
    protected function setUp(): void
    {
        parent::setUp();

        // Laravel no controla el token CSRF en el entorno "testing".
        $this->app['env'] = 'local';
    }

    private function enviarVencido(string $uri = '/ingresar')
    {
        return $this->withSession(['_token' => 'token-actual'])
            ->post($uri, ['_token' => 'token-viejo', 'username' => '118', 'password' => 'x']);
    }

    public function test_muestra_el_login_con_aviso_y_token_nuevo(): void
    {
        $this->enviarVencido()
            ->assertStatus(419)
            ->assertSee('La página había vencido, ingresá de nuevo.')
            ->assertSee('value="token-actual"', false)
            ->assertDontSee('está abierta la sesión');

        $this->assertGuest();
    }

    public function test_avisa_si_hay_otra_sesion_abierta(): void
    {
        $this->actingAs((new User)->forceFill(['id' => 9000, 'username' => 'otra.persona']));

        $this->enviarVencido()
            ->assertStatus(419)
            ->assertSee('está abierta la sesión de otra.persona');
    }

    public function test_los_demas_formularios_no_cambian(): void
    {
        $this->enviarVencido('/usuario/guardar')
            ->assertStatus(419)
            ->assertDontSee('La página había vencido');
    }
}
