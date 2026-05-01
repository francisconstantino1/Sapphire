@php
    /** @var string $prefix Unique prefix for IDs (e.g. profile, add-user) */
    $prefix = $prefix ?? 'pw';
@endphp
<div class="pw-strength-block" data-pw-prefix="{{ $prefix }}">
    <div class="pw-strength-bar" data-pw-strength-bar aria-hidden="true">
        @for ($i = 0; $i < 5; $i++)
            <span class="pw-strength-segment"></span>
        @endfor
    </div>
    <div id="{{ $prefix }}-password-hints-content" class="pw-strength-hints">
        <div class="pw-strength-level-row">
            <span class="pw-strength-label">Level:</span>
            <span class="pw-strength-level" id="{{ $prefix }}-pw-level">Empty</span>
        </div>
        <h6 class="pw-strength-heading">Your password must contain:</h6>
        <ul class="pw-strength-rules">
            <li class="pw-rule" data-rule="min-length">
                <span class="pw-rule-icon pw-rule-check" aria-hidden="true"><i class="fas fa-circle-check"></i></span>
                <span class="pw-rule-icon pw-rule-x" aria-hidden="true"><i class="fas fa-circle-xmark"></i></span>
                Minimum number of characters is 6.
            </li>
            <li class="pw-rule" data-rule="lowercase">
                <span class="pw-rule-icon pw-rule-check" aria-hidden="true"><i class="fas fa-circle-check"></i></span>
                <span class="pw-rule-icon pw-rule-x" aria-hidden="true"><i class="fas fa-circle-xmark"></i></span>
                Should contain lowercase.
            </li>
            <li class="pw-rule" data-rule="uppercase">
                <span class="pw-rule-icon pw-rule-check" aria-hidden="true"><i class="fas fa-circle-check"></i></span>
                <span class="pw-rule-icon pw-rule-x" aria-hidden="true"><i class="fas fa-circle-xmark"></i></span>
                Should contain uppercase.
            </li>
            <li class="pw-rule" data-rule="numbers">
                <span class="pw-rule-icon pw-rule-check" aria-hidden="true"><i class="fas fa-circle-check"></i></span>
                <span class="pw-rule-icon pw-rule-x" aria-hidden="true"><i class="fas fa-circle-xmark"></i></span>
                Should contain numbers.
            </li>
            <li class="pw-rule" data-rule="special-characters">
                <span class="pw-rule-icon pw-rule-check" aria-hidden="true"><i class="fas fa-circle-check"></i></span>
                <span class="pw-rule-icon pw-rule-x" aria-hidden="true"><i class="fas fa-circle-xmark"></i></span>
                Should contain special characters.
            </li>
        </ul>
    </div>
</div>
