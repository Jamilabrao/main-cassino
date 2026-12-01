@php

    use App\Models\WithdrawAffiliate;

    $totalRewards = WithdrawAffiliate::where('email', auth()->user()->email)
        ->where('status', '!=', 420)
        ->sum('amount');

    $totalRewards += auth()->user()->referRewards;

    $paymentsReceived = WithdrawAffiliate::where('email', auth()->user()->email)
        ->where('status', '=', 1)
        ->sum('amount');

@endphp

@include('partials.styles')

<x-filament-panels::page>

    <div class="user-wallet-wapper">
        <div class="user-wallet">
            <x-filament::section style="padding: 0.5rem;">

                <span class="font-wallet" style="font-size: 1.5rem;">R$ {{auth()->user()->referRewards}}</span>
                <br>
                <span class="font-wallet" style="font-size: 1rem; opacity: 50%;">Saldo Atual</span>
                <br>

                <livewire:request-wallet />


            </x-filament::section>
            <br>
            <x-filament::section style="padding: 0.5rem;">
                <div class="user-wallet">

                    <span class="font-wallet" style="font-size: 1.5rem;">R$ {{$totalRewards}}</span>
                    <br>
                    <span class="font-wallet" style="font-size: 1rem; opacity: 50%;">Comissões acumuladas</span>


                </div>
            </x-filament::section>
            <br>
            <x-filament::section style="padding: 0.5rem;">
                <div class="user-wallet">

                    <span class="font-wallet" style="font-size: 1.5rem;">R$ {{$paymentsReceived}}</span>
                    <br>
                    <span class="font-wallet" style="font-size: 1rem; opacity: 50%;">Pagamentos já recebidos</span>


                </div>
            </x-filament::section>
        </div>
        
        <div class="withdrawn-affiliate" >
            {{ $this->table }}
        </div>
        
    </div>

    <style>
     
     @media (max-width: 1180px) {
        .user-wallet-wapper {
            flex-direction: column;
        }

        .withdrawn-affiliate{
            width: 90%;
            margin-top: 10rem;
        }

    }

    .user-wallet-wapper {
        display: flex;
        gap: 1.5rem;
        
    }

    .withdrawn-affiliate{
        width: 90%;

    }

    .user-wallet{
        width: 20rem;
        max-height: 20rem;
        
    }

    .font-wallet{
        color: var(--primary-color);
        font-weight: bold;
    }

    .button-withdraw-wallet{
        align-items: center;
        width: 100%;
        background-color: var(--primary-color);
        border-radius: .375rem;
        color: black;
        font-size: 1rem;
        font-weight: bold;
        justify-content: center;
        padding: .8rem .75rem;
        margin-top: 1rem;

    }
    </style>

</x-filament-panels::page>


