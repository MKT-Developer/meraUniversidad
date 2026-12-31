{{-- Ilustración del panel de las páginas de error (layouts/error). SVG en línea con la paleta MERA:
     no depende de archivos ni del build. Variable: $art (candado, reloj, archivo, enchufe,
     engranes o libro, que es la de respaldo). --}}
<svg class="mera-error-art" viewBox="0 0 320 280" fill="none" xmlns="http://www.w3.org/2000/svg" focusable="false">
    <circle cx="160" cy="140" r="138" fill="#fff" fill-opacity=".12"/><circle cx="160" cy="140" r="108" fill="#fff" fill-opacity=".12"/>
    @switch($art ?? 'libro')
    @case('candado')
        <path d="M116 130V100a44 44 0 0 1 88 0v30" fill="none" stroke="#fff" stroke-width="18"/>
        <rect x="90" y="124" width="140" height="114" rx="18" fill="#fff"/>
        <path d="M90 206h140v14a18 18 0 0 1-18 18H108a18 18 0 0 1-18-18z" fill="#93C01F"/>
        <circle cx="160" cy="160" r="13" fill="#024D25"/><path d="M160 162v24" stroke="#024D25" stroke-width="10" stroke-linecap="round"/>
        @break
    @case('reloj')
        <path d="m108 214-18 26m122-26 18 26" stroke="#024D25" stroke-width="12" stroke-linecap="round"/>
        <path d="M70 92a34 34 0 0 1 48-40zm180 0a34 34 0 0 0-48-40z" fill="#93C01F"/>
        <circle cx="160" cy="146" r="82" fill="#fff" stroke="#024D25" stroke-width="10"/>
        <path d="M160 80v10m0 112v10m66-66h-10M104 146H94" stroke="#55882B" stroke-width="6" stroke-linecap="round"/>
        <path d="M160 146V104" stroke="#024D25" stroke-width="9" stroke-linecap="round"/><path d="m160 146 30 20" stroke="#93C01F" stroke-width="9" stroke-linecap="round"/><circle cx="160" cy="146" r="8" fill="#024D25"/>
        @break
    @case('archivo')
        <path d="M98 38h84l42 42v136H98z" fill="#fff" stroke="#fff" stroke-width="10" stroke-linejoin="round"/>
        <path d="M182 38v42h42z" fill="#81CFF4" stroke="#81CFF4" stroke-width="10" stroke-linejoin="round"/>
        <path d="M160 170v-60m-26 24 26-26 26 26" fill="none" stroke="#93C01F" stroke-width="14" stroke-linecap="round" stroke-linejoin="round"/>
        <path d="M66 190h188v40a14 14 0 0 1-14 14H80a14 14 0 0 1-14-14z" fill="#024D25"/><path d="M134 217h52" stroke="#93C01F" stroke-width="8" stroke-linecap="round"/>
        @break
    @case('enchufe')
        <path d="M6 226c44 0 30-76 84-76m140 0c54 0 40-76 84-76" fill="none" stroke="#024D25" stroke-width="12" stroke-linecap="round"/>
        <path d="M128 134h22m-22 32h22" stroke="#93C01F" stroke-width="11" stroke-linecap="round"/>
        <rect x="76" y="112" width="54" height="76" rx="16" fill="#fff"/><rect x="190" y="112" width="54" height="76" rx="16" fill="#fff"/>
        <path d="M193 134h14m-14 32h14" stroke="#024D25" stroke-width="11"/>
        <path d="M170 98V70m-16 34-14-20m46 20 14-20M170 202v28m-16-34-14 20m46-20 14 20" stroke="#fff" stroke-width="7" stroke-linecap="round"/>
        @break
    @case('engranes')
        <path d="M190.3 146.0L209.1 148.1L209.1 171.9L190.3 174.0L183.7 189.9L195.5 204.7L178.7 221.5L163.9 209.7L148.0 216.3L145.9 235.1L122.1 235.1L120.0 216.3L104.1 209.7L89.3 221.5L72.5 204.7L84.3 189.9L77.7 174.0L58.9 171.9L58.9 148.1L77.7 146.0L84.3 130.1L72.5 115.3L89.3 98.5L104.1 110.3L120.0 103.7L122.1 84.9L145.9 84.9L148.0 103.7L163.9 110.3L178.7 98.5L195.5 115.3L183.7 130.1Z" fill="#fff" stroke="#fff" stroke-width="6" stroke-linejoin="round"/><circle cx="134" cy="160" r="25" fill="#024D25"/>
        <path d="M257.1 80.3L269.5 81.1L269.5 94.9L257.1 95.7L253.4 104.5L261.6 113.9L251.9 123.6L242.5 115.4L233.7 119.1L232.9 131.5L219.1 131.5L218.3 119.1L209.5 115.4L200.1 123.6L190.4 113.9L198.6 104.5L194.9 95.7L182.5 94.9L182.5 81.1L194.9 80.3L198.6 71.5L190.4 62.1L200.1 52.4L209.5 60.6L218.3 56.9L219.1 44.5L232.9 44.5L233.7 56.9L242.5 60.6L251.9 52.4L261.6 62.1L253.4 71.5Z" fill="#93C01F" stroke="#93C01F" stroke-width="5" stroke-linejoin="round"/><circle cx="226" cy="88" r="14" fill="#024D25"/>
        @break
    @default
        <path d="M160 122c-34-20-78-22-116-12v124c38-10 82-8 116 12 34-20 78-22 116-12V110c-38-10-82-8-116 12z" fill="#024D25"/>
        <path d="M160 108c-30-18-68-20-104-10v122c36-10 74-8 104 10z" fill="#fff"/><path d="M160 108c30-18 68-20 104-10v122c-36-10-74-8-104 10z" fill="#E3F0D0"/>
        <path d="M78 126c20-3 40-1 60 7m-60 19c20-3 40-1 60 7m-60 19c14-2 26-1 38 2" fill="none" stroke="#93C01F" stroke-width="7" stroke-linecap="round"/>
        <path d="m240 146 32 34" stroke="#93C01F" stroke-width="18" stroke-linecap="round"/><circle cx="212" cy="112" r="42" fill="#fff" stroke="#024D25" stroke-width="10"/>
        <path d="M199 101a13 13 0 1 1 19 11c-5 3-6 6-6 11" fill="none" stroke="#024D25" stroke-width="8" stroke-linecap="round"/><circle cx="212" cy="136" r="5" fill="#024D25"/>
    @endswitch
</svg>
