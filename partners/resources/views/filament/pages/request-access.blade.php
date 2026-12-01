<x-filament-panels::page.simple>
    <p style="opacity:0.8;font-size:0.95rem;text-align:center;">Somente usuários que foram aprovados no programa de afiliados podem acessar o painel.</p>

    @if ($status === 'non-affiliate')
        <form wire:submit="submit">
            {{ $this->form }}

            <x-filament::button type="submit" style="font-size: 1rem; width: 100%; margin: 1.5rem 0; padding: 0.8rem 1rem; text-transform: uppercase">
                Solicitar Acesso
            </x-filament::button>
        </form>
    @else
        <div @style(['border-radius: 0.5rem;width: 100%;padding: 14px;text-align: center;',
            'background-color: #022c22; color: #6ee7b7;' => $status === 'requested',
            'background-color: #fbbe2416; color: #fbbf24;' => $status === 'pending',
            'background-color: #4c0519e1; color: #fda4af;' => $status === 'rejected',
        ])>
            {{ match ($status) {
                'requested' => __('Sua solicitação de afiliação foi enviada e será avaliada em breve.'),
                'pending' => __('Você possui uma solicitação de afiliação pendente.'),
                'rejected' => __('Infelizmente, você não foi aprovado para participar do programa de afiliados.'),
                'non-cpf' => __('Para solicitar, você precisa cadastrar seu cpf no site.'),
                default => '',
            } }}
        </div>
    @endif

    <p style="opacity:0.8;font-size:0.7rem;text-align:center;">Reservamos o direito de aceitar ou recusar a inscrição de um afiliado sem fornecer justificativas.</p>

    <x-filament-actions::modals />
</x-filament-panels::page.simple>
