<!DOCTYPE html>
<html lang="en">
<head>
<meta charset="UTF-8">
<style>
  /* ── Base ─────────────────────────────────────────────────────────── */
  * { margin: 0; padding: 0; box-sizing: border-box; }

  body {
    font-family: Tahoma, Arial, sans-serif;
    font-size: 12pt;
    background: #fff;
    color: #000;
  }

  /* ── Paper: Letter 8.5 × 11 in ───────────────────────────────────── */
  .certificate-paper {
    position: relative;
    width: 8.5in;
    height: 11in;
    margin: 0 auto;
    padding: 0.5in;
    background: #fff;
    overflow: hidden;
  }

  /* ── Decorative double border ─────────────────────────────────────── */
  .border-layer {
    position: absolute;
    top: 0.25in;
    left: 0.25in;
    right: 0.25in;
    bottom: 0.25in;
    border: 3px double #124768;
    pointer-events: none;
    z-index: 2;
  }
  .border-layer::after {
    content: '';
    position: absolute;
    top: 3px; left: 3px; right: 3px; bottom: 3px;
    border: 1px solid #124768;
  }

  /* ── Watermark seal (centered behind content) ─────────────────────── */
  .watermark-layer {
    position: absolute;
    top: 50%;
    left: 50%;
    transform: translate(-50%, -50%);
    width: 5.36in;
    height: 5.15in;
    pointer-events: none;
    z-index: 1;
    opacity: 0.08;
  }
  .watermark-layer img {
    width: 100%;
    height: 100%;
    object-fit: contain;
    filter: brightness(1.7) contrast(0.3);
  }

  /* ── Content canvas sits above watermark ──────────────────────────── */
  .content-canvas {
    position: relative;
    width: 100%;
    height: 100%;
    z-index: 3;
    display: flex;
    flex-direction: column;
  }

  /* ── Header: left logo · centre text · right logo ─────────────────── */
  .header-section {
    display: flex;
    align-items: center;
    justify-content: space-between;
    height: 1.5in;
    margin-bottom: 0.15in;
  }
  .header-logo-left,
  .header-logo-right {
    flex-shrink: 0;
  }
  .header-logo-left img  { width: 1.17in; height: 1.17in; object-fit: contain; }
  .header-logo-right img { width: 1.60in; height: 1.47in; object-fit: contain; }

  .header-text-block {
    flex: 1;
    text-align: center;
    font-size: 11pt;
    font-weight: bold;
    line-height: 1.35;
    color: #000;
    padding: 0 8px;
  }
  .header-text-block .brgy-name {
    font-size: 12pt;
  }
  .header-text-block .office-title {
    font-weight: normal;
    font-size: 10.5pt;
    margin-top: 2px;
  }

  /* ── Certificate title ────────────────────────────────────────────── */
  .title-section {
    text-align: center;
    margin-top: 0.15in;
    margin-bottom: 0.3in;
  }
  .title-section h1 {
    font-family: Arial, sans-serif;
    font-size: 34pt;
    font-weight: 800;
    color: #124768;
    letter-spacing: -0.01em;
    line-height: 1.1;
  }

  /* ── Body text ────────────────────────────────────────────────────── */
  .body-section {
    font-size: 12pt;
    line-height: 1.7;
    color: #000;
    flex: 1;
  }
  .salutation {
    font-weight: bold;
    margin-bottom: 0.2in;
  }
  .main-paragraph,
  .secondary-paragraph,
  .signoff-paragraph {
    text-align: justify;
    text-indent: 0.5in;
    margin-bottom: 0.2in;
  }
  .highlight-text {
    font-weight: bold;
  }

  /* ── Footer: signature block ──────────────────────────────────────── */
  .footer-section {
    display: flex;
    justify-content: space-between;
    align-items: flex-end;
    margin-top: 0.4in;
    padding-bottom: 0.1in;
  }
  .footer-left  { width: 2.5in; }
  .footer-right { width: 3.5in; }

  .signature-block { text-align: center; }
  .signature-line  {
    width: 80%;
    height: 1px;
    background: #000;
    margin: 0 auto 6px;
  }
  .signature-image {
    display: block;
    margin: 0 auto 4px;
    max-height: 0.6in;
    max-width: 2.4in;
    object-fit: contain;
  }
  .signature-name  { font-weight: bold; font-size: 12pt; }
  .signature-title { font-size: 11pt; color: #4b5563; }

  /* ── Rainbow year watermark (bottom-right decorative) ─────────────── */
  .year-watermark {
    position: absolute;
    bottom: 0.35in;
    right: 0.65in;
    font-family: 'Arial Black', Arial, sans-serif;
    font-size: 36pt;
    font-weight: 900;
    background: linear-gradient(90deg,
      #A603AB 0%, #E81766 12%, #EE3F17 27%,
      #FFFF00 48%, #1A8D48 65%, #0819FB 79%, #A603AB 100%);
    -webkit-background-clip: text;
    -webkit-text-fill-color: transparent;
    pointer-events: none;
    z-index: 4;
  }

  /* ── Print overrides ─────────────────────────────────────────────── */
  @media print {
    body { background: #fff !important; }
    .certificate-paper {
      width: 8.5in !important;
      height: 11in !important;
      padding: 0.5in !important;
      box-shadow: none !important;
      page-break-after: avoid;
    }
  }
  @page { size: letter portrait; margin: 0; }
</style>
</head>
<body>
<div class="certificate-paper">

  <!-- Watermark seal behind everything -->
  <div class="watermark-layer">{{OFFICIAL_SEAL_WATERMARK}}</div>

  <!-- Decorative double border frame -->
  <div class="border-layer"></div>

  <!-- Main printable content -->
  <div class="content-canvas">

    <!-- 3-column header -->
    <div class="header-section">
      <div class="header-logo-left">{{BARANGAY_LOGO}}</div>

      <div class="header-text-block">
        <div>Republic of the Philippines</div>
        <div>Province of Zambales</div>
        <div>Municipality of Subic</div>
        <div class="brgy-name">{{BARANGAY}}</div>
        <div class="office-title">OFFICE OF THE PUNONG BARANGAY</div>
      </div>

      <div class="header-logo-right">{{BAGONG_PILIPINAS_LOGO}}</div>
    </div>

    <!-- Title -->
    <div class="title-section">
      <h1>CERTIFICATE OF RESIDENCY</h1>
    </div>

    <!-- Body -->
    <div class="body-section">
      <p class="salutation">TO WHOM IT MAY CONCERN,</p>

      <p class="main-paragraph">
        This is to certify that <span class="highlight-text">{{FULL_NAME}}</span>,
        {{RESIDENCY_DETAILS}}
      </p>

      <p class="secondary-paragraph">
        This certification is issued upon request of the abovementioned name for
        <span class="highlight-text">{{PURPOSE}}</span>.
      </p>

      <p class="signoff-paragraph">
        IN WITNESS WHEREOF, I have hereunto set my hand and affixed the official seal
        of this office, and issued this presents in the Municipality of Subic,
        Province of Zambales this <span class="highlight-text">{{DATE_DAY}}</span><span class="highlight-text">{{DATE_SUFFIX}}</span>
        day of <span class="highlight-text">{{DATE_MONTH}}</span>,
        <span class="highlight-text">{{DATE_YEAR}}</span>.
      </p>
    </div>

    <!-- Signature -->
    <div class="footer-section">
      <div class="footer-left">
        <!-- Physical stamp placement area — left blank intentionally -->
      </div>
      <div class="footer-right">
        <div class="signature-block">
          {{CHAIRMAN_SIGNATURE}}
          <div class="signature-line"></div>
          <div class="signature-name">{{CAPTAIN_NAME}}</div>
          <div class="signature-title">Punong Barangay</div>
        </div>
      </div>
    </div>

  </div><!-- /content-canvas -->

  <!-- Decorative rainbow year watermark (bottom-right) -->
  <div class="year-watermark">{{CERT_YEAR}}</div>

</div><!-- /certificate-paper -->
</body>
</html>
