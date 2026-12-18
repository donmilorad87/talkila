@php($euro = fn (int $cents) => number_format(max(0, $cents) / 100, 2, ',', '.'))
<div class="setting-page white-box p16mob payouts">

    <div class="setting-tabs">
        <div class="show-for-medium">
            @include('frontend.partials.components.settings-menu', [
                'pointer' => __('PAYOUT'),
            ])
        </div>
    </div>

    @if (session('payout_status'))
        <p class="payouts__notice" role="status">{{ session('payout_status') }}</p>
    @endif

    <section class="payouts__section" aria-labelledby="payouts-balance">
        <h2 id="payouts-balance" class="payouts__title">{{ __('Your balance') }}</h2>
        <dl class="payouts__balance">
            <div>
                <dt>{{ __('Available to pay out') }}</dt>
                <dd class="payoutTotalEarnings">{{ $euro($balance['available']) }} €</dd>
            </div>
            <div>
                <dt>{{ __('Pending') }}</dt>
                <dd>{{ $euro($balance['pending']) }} €</dd>
            </div>
        </dl>
        <p class="payouts__hint">{{ __('Earnings become available :days days after the talk, when no refund is open for it.', ['days' => \App\Services\RefundService::REQUEST_WINDOW_DAYS]) }}</p>

        <form method="POST" action="{{ route('settings_payout_request') }}" class="payouts__form">
            @csrf
            <label for="payout-amount">{{ __('Amount (€)') }}</label>
            <input id="payout-amount" name="amount" type="text" inputmode="decimal" required autocomplete="off"
                   pattern="\d{1,7}([.,]\d{1,2})?" value="{{ old('amount') }}"
                   aria-describedby="payout-amount-error" @error('amount') aria-invalid="true" @enderror>
            @error('amount')<p id="payout-amount-error" class="payouts__error" role="alert">{{ $message }}</p>@enderror
            <button type="submit" class="btn">{{ __('Request payout') }}</button>
        </form>
    </section>

    <section class="payouts__section" aria-labelledby="payouts-destination">
        <h2 id="payouts-destination" class="payouts__title">{{ __('Payout destination') }}</h2>
        @if ($destination)
            <p>{{ $destination->method == \App\Models\ProfilPayoutMethod::METHOD['paypal'] ? 'PayPal' : 'IBAN' }}: {{ $destination->masked() }}</p>
            @if ($holdUntil && $holdUntil->isFuture())
                <p class="payouts__hint">{{ __('For your security, payouts are possible from :date.', ['date' => $holdUntil->format('d.m.Y H:i')]) }}</p>
            @endif
        @else
            <p>{{ __('No payout destination yet.') }}</p>
        @endif
        <p class="payouts__hint">{{ __('Payouts are sent to PayPal. Changing the destination needs your password; you get an e-mail and payouts wait :hours hours.', ['hours' => \App\Services\PayoutService::HOLD_HOURS]) }}</p>

        <form method="POST" action="{{ route('settings_payout_destination') }}" class="payouts__form">
            @csrf
            <fieldset>
                <legend>{{ __('Where should we send your money?') }}</legend>
                <label><input type="radio" name="method" value="paypal" @checked(old('method', 'paypal') === 'paypal')> PayPal</label>
                <label><input type="radio" name="method" value="iban" @checked(old('method') === 'iban')> {{ __('BANK_TRANSFER') }}</label>
            </fieldset>
            <label for="payout-paypal">{{ __('PayPal e-mail (for PayPal)') }}</label>
            <input id="payout-paypal" name="paypal_email" type="email" autocomplete="email" value="{{ old('paypal_email') }}">
            @error('paypal_email')<p class="payouts__error" role="alert">{{ $message }}</p>@enderror
            <label for="payout-iban">{{ __('IBAN (for a bank transfer)') }}</label>
            <input id="payout-iban" name="iban" type="text" autocomplete="off" value="{{ old('iban') }}">
            @error('iban')<p class="payouts__error" role="alert">{{ $message }}</p>@enderror
            <label for="payout-holder">{{ __('ACCOUNT_HOLDER') }}</label>
            <input id="payout-holder" name="holder" type="text" autocomplete="name" value="{{ old('holder') }}">
            @error('holder')<p class="payouts__error" role="alert">{{ $message }}</p>@enderror
            <label for="payout-password">{{ __('Current password') }}</label>
            <input id="payout-password" name="current_password" type="password" required autocomplete="current-password">
            @error('current_password')<p class="payouts__error" role="alert">{{ $message }}</p>@enderror
            @error('method')<p class="payouts__error" role="alert">{{ $message }}</p>@enderror
            <button type="submit" class="btn">{{ __('Save destination') }}</button>
        </form>
    </section>

    <section class="payouts__section" aria-labelledby="payouts-history">
        <h2 id="payouts-history" class="payouts__title">{{ __('Payout history') }}</h2>
        @if ($requests->isEmpty() && $statements->isEmpty())
            <p>{{ __('No payouts yet.') }}</p>
        @else
            <table class="payouts__table">
                <thead>
                <tr>
                    <th scope="col">{{ __('Date') }}</th>
                    <th scope="col">{{ __('Amount') }}</th>
                    <th scope="col">{{ __('Destination') }}</th>
                    <th scope="col">{{ __('Status') }}</th>
                </tr>
                </thead>
                <tbody>
                @foreach ($requests as $payout)
                    <tr>
                        <td>{{ $payout->created_at->format('d.m.Y H:i') }}</td>
                        <td>{{ $payout->amount() }} €</td>
                        <td>{{ $payout->destination_masked }}</td>
                        <td>{{ __('payout_status_'.$payout->status) }}@if ($payout->status === 'failed') <small>({{ __('the amount is back on your balance') }})</small>@endif</td>
                    </tr>
                @endforeach
                @foreach ($statements as $statement)
                    <tr>
                        <td>{{ \Carbon\Carbon::parse($statement->getRawOriginal('payout_date'))->format('m.Y') }}</td>
                        <td>{{ number_format((float) $statement->price, 2, ',', '.') }} €</td>
                        <td></td>
                        <td>{{ __('Monthly statement') }}</td>
                    </tr>
                @endforeach
                </tbody>
            </table>
        @endif
    </section>
</div>
