{{--
    Reusable bot trap for public forms — pairs with
    App\Http\Middleware\VerifyHumanSubmission (alias `human`) on the
    receiving route. Renders two hidden fields:

    - A decoy text input real users never see or fill. Hidden via absolute
      off-screen positioning (not a plain `display:none`/`visibility:hidden`,
      which some bots specifically detect and skip) plus aria-hidden,
      tabindex="-1" and autocomplete="off" so it's unreachable by keyboard
      nav, screen readers, and autofill alike.
    - An encrypted "form rendered at" timestamp used to reject submissions
      that arrive faster than a human could plausibly fill the form.

    Field names come from config/honeypot.php so they stay in sync with the
    middleware defaults; pass a suffix if a page renders more than one of
    these forms (e.g. <x-honeypot suffix="2" />) so field names don't clash.
--}}
@props(['suffix' => ''])

@php
    $honeypotField = config('honeypot.field_name').$suffix;
    $timestampField = config('honeypot.timestamp_field_name').$suffix;
@endphp

<div style="position:absolute; left:-9999px; top:-9999px; width:1px; height:1px; overflow:hidden;" aria-hidden="true">
    <label for="{{ $honeypotField }}">Leave this field blank</label>
    <input
        type="text"
        id="{{ $honeypotField }}"
        name="{{ $honeypotField }}"
        value=""
        tabindex="-1"
        autocomplete="off"
        aria-hidden="true"
    >
</div>
<input type="hidden" name="{{ $timestampField }}" value="{{ encrypt(now()->timestamp) }}">
