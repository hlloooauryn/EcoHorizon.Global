@props(['selected' => '+62'])

@php
    $countryCodes = [
        '+62' => 'ID +62 (Indonesia)',
        '+65' => 'SG +65 (Singapore)',
        '+60' => 'MY +60 (Malaysia)',
        '+81' => 'JP +81 (Japan)',
        '+82' => 'KR +82 (South Korea)',
        '+86' => 'CN +86 (China)',
        '+852' => 'HK +852 (Hong Kong)',
        '+61' => 'AU +61 (Australia)',
        '+971' => 'AE +971 (United Arab Emirates)',
        '+31' => 'NL +31 (Netherlands)',
        '+49' => 'DE +49 (Germany)',
        '+32' => 'BE +32 (Belgium)',
        '+44' => 'GB +44 (United Kingdom)',
        '+1' => 'US/CA +1 (USA / Canada)',
        '+55' => 'BR +55 (Brazil)',
        '+33' => 'FR +33 (France)',
        '+66' => 'TH +66 (Thailand)',
        '+84' => 'VN +84 (Vietnam)',
        '+91' => 'IN +91 (India)',
        '+966' => 'SA +966 (Saudi Arabia)',
    ];
@endphp

@foreach($countryCodes as $code => $label)
    <option value="{{ $code }}" {{ $selected === $code ? 'selected' : '' }}>{{ $label }}</option>
@endforeach
