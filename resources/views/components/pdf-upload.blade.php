@props(['tool'])

@php
    $slug = $tool['slug'] ?? '';
    $mode = $tool['mode'] ?? '';
    $multiple = !empty($tool['multiple']);

    if ($slug === 'jpg-to-pdf') {
        $buttonText = 'Select JPG images';
        $dropText = 'or drop JPG images here';
    } elseif ($slug === 'png-to-pdf') {
        $buttonText = 'Select PNG images';
        $dropText = 'or drop PNG images here';
    } elseif ($slug === 'webp-to-pdf') {
        $buttonText = 'Select WEBP images';
        $dropText = 'or drop WEBP images here';
    } elseif ($slug === 'avif-to-pdf') {
        $buttonText = 'Select AVIF images';
        $dropText = 'or drop AVIF images here';
    } elseif ($mode === 'image_to_pdf') {
        $buttonText = 'Select images';
        $dropText = 'or drop images here';
    } else {
        $buttonText = $multiple ? 'Select PDF files' : 'Select PDF file';
        $dropText = $multiple ? 'or drop PDFs here' : 'or drop a PDF here';
    }
@endphp

<div
    id="pdf-dropzone"
    data-accept="{{ $tool['accept'] }}"
    data-multiple="{{ $multiple ? '1' : '0' }}"
    class="py-12 sm:py-20 px-4 text-center rounded-2xl transition-colors duration-150 select-none"
>
    <input id="pdf-file-input" type="file" accept="{{ $tool['accept'] }}" {{ $multiple ? 'multiple' : '' }} class="hidden">

    <h1 class="text-3xl sm:text-4xl lg:text-[42px] font-extrabold tracking-tight text-[#101828] dark:text-white leading-tight">
        {{ $tool['name'] }}
    </h1>

    <p class="mt-3 text-base sm:text-lg text-[#64748B] dark:text-slate-400 max-w-2xl mx-auto leading-relaxed">
        {{ $tool['desc'] }}
    </p>

    <div class="mt-8 flex items-center justify-center">
        <button
            type="button"
            id="pdf-choose-btn"
            class="w-full max-w-[300px] sm:w-[410px] sm:max-w-none h-[76px] sm:h-[100px] px-6 rounded-2xl bg-[#7C22F5] hover:bg-[#6418D9] active:scale-[0.99] text-white text-xl sm:text-2xl font-bold shadow-lg shadow-[#7C22F5]/20 transition-all duration-150 inline-flex items-center justify-center cursor-pointer"
        >
            <span>{{ $buttonText }}</span>
        </button>
    </div>

    <p class="mt-3 text-xs sm:text-sm text-[#64748B] dark:text-slate-400 font-medium">
        {{ $dropText }}
    </p>
</div>
