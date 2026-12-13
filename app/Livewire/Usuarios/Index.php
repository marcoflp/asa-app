<?php

namespace App\Livewire\Usuarios;

use App\Models\User;
use Illuminate\Support\Facades\Gate;
use Livewire\Component;

class Index extends Component
{
    public ?int $deletingId = null;

    public function confirmDelete(int $id): void
    {
        $this->deletingId = $id;
    }

    public function delete(): void
    {
        Gate::authorize('gerenciar-usuarios');

        if (! $this->deletingId) {
            return;
        }

        // impede o usuário de apagar a própria conta
        if ($this->deletingId === auth()->id()) {
            $this->deletingId = null;
            session()->flash('error', 'Você não pode excluir o seu próprio usuário.');
            return;
        }

        User::findOrFail($this->deletingId)->delete();
        $this->deletingId = null;
        session()->flash('success', 'Usuário removido com sucesso.');
    }

    public function render()
    {
        return view('livewire.usuarios.index', [
            'users' => User::orderBy('name')->get(),
        ])->layout('layouts.app', ['title' => 'Usuários']);
    }
}