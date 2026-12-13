<?php

use App\Livewire\Usuarios\Form as UsuarioForm;
use App\Livewire\Usuarios\Index as UsuarioIndex;
use App\Models\User;
use Livewire\Livewire;

// ---------- Acesso às páginas ----------

test('usuário comum não acessa as páginas de usuários', function () {
    $comum = User::factory()->create();
    $outro = User::factory()->create();

    $this->actingAs($comum);

    $this->get(route('usuarios.index'))->assertForbidden();
    $this->get(route('usuarios.create'))->assertForbidden();
    $this->get(route('usuarios.edit', $outro))->assertForbidden();
});

test('admin acessa as páginas de usuários', function () {
    $admin = User::factory()->admin()->create();
    $outro = User::factory()->create();

    $this->actingAs($admin);

    $this->get(route('usuarios.index'))->assertOk()->assertSee('Gerenciar Usuários');
    $this->get(route('usuarios.create'))->assertOk();
    $this->get(route('usuarios.edit', $outro))->assertOk();
});

test('menu de gerenciar usuários só aparece para admin', function () {
    $this->actingAs(User::factory()->create())
        ->get(route('produtos.index'))
        ->assertDontSee(route('usuarios.index'));

    $this->actingAs(User::factory()->admin()->create())
        ->get(route('produtos.index'))
        ->assertSee(route('usuarios.index'));
});

// ---------- Exclusão ----------

test('admin exclui outro usuário', function () {
    $admin = User::factory()->admin()->create();
    $alvo = User::factory()->create();

    Livewire::actingAs($admin)
        ->test(UsuarioIndex::class)
        ->call('confirmDelete', $alvo->id)
        ->call('delete')
        ->assertSet('deletingId', null);

    expect(User::find($alvo->id))->toBeNull();
});

test('admin não consegue excluir a si mesmo', function () {
    $admin = User::factory()->admin()->create();

    Livewire::actingAs($admin)
        ->test(UsuarioIndex::class)
        ->call('confirmDelete', $admin->id)
        ->call('delete');

    expect(User::find($admin->id))->not->toBeNull();
});

test('usuário comum não consegue chamar o delete', function () {
    $comum = User::factory()->create();
    $alvo = User::factory()->create();

    Livewire::actingAs($comum)
        ->test(UsuarioIndex::class)
        ->set('deletingId', $alvo->id)
        ->call('delete')
        ->assertForbidden();

    expect(User::find($alvo->id))->not->toBeNull();
});

// ---------- Marcar como admin ----------

test('admin cria um novo usuário administrador', function () {
    Livewire::actingAs(User::factory()->admin()->create())
        ->test(UsuarioForm::class)
        ->set('name', 'Nova Admin')
        ->set('email', 'nova.admin@example.com')
        ->set('password', 'senha-segura-123')
        ->set('password_confirmation', 'senha-segura-123')
        ->set('is_admin', true)
        ->call('save')
        ->assertHasNoErrors();

    expect(User::where('email', 'nova.admin@example.com')->first()->is_admin)->toBeTrue();
});

test('admin não tira o próprio acesso de admin', function () {
    $admin = User::factory()->admin()->create();

    Livewire::actingAs($admin)
        ->test(UsuarioForm::class, ['user' => $admin])
        ->set('is_admin', false)
        ->call('save')
        ->assertHasNoErrors();

    expect($admin->fresh()->is_admin)->toBeTrue();
});

test('usuário comum não consegue salvar pelo formulário', function () {
    $comum = User::factory()->create();

    Livewire::actingAs($comum)
        ->test(UsuarioForm::class, ['user' => $comum])
        ->set('is_admin', true)
        ->call('save')
        ->assertForbidden();

    expect($comum->fresh()->is_admin)->toBeFalse();
});
