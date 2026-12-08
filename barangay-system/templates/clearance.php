<!DOCTYPE html>
<html lang="en">
<head>
<meta charset="UTF-8">
<meta name="viewport" content="width=device-width, initial-scale=1.0">
<title>Barangay Clearance</title>
<style>
/* ==========================================================================
   FONTS
========================================================================== */
:root {
    --font-classic: 'Tahoma', system-ui, -apple-system, sans-serif;
}

* {
    margin: 0;
    padding: 0;
    box-sizing: border-box;
}

body {
    font-family: var(--font-classic);
}

/* ==========================================================================
   THE CERTIFICATE (Letter size: 8.5in x 11in)
========================================================================== */
.certificate-paper {
    position: relative;
    box-sizing: border-box;
    width: 8.5in;
    height: 11in;
    min-width: 8.5in;
    min-height: 11in;
    background: #ffffff;
    color: #000000;
    padding: 0.5in;
    display: flex;
    flex-direction: column;
    justify-content: flex-start;
    overflow: hidden;
}

.watermark-layer {
    position: absolute;
    top: 50%;
    left: 50%;
    transform: translate(-50%, -50%);
    width: 5.36in;
    height: 5.15in;
    pointer-events: none;
    z-index: 1;
    opacity: 0.2;
}

.watermark-img {
    width: 100%;
    height: 100%;
    object-fit: contain;
    filter: brightness(1.7) contrast(0.3);
}

.content-canvas {
    position: relative;
    width: 100%;
    height: 100%;
    z-index: 3;
    display: flex;
    flex-direction: column;
}

/* ==========================================================================
   CLASSIC VIEW STYLES
========================================================================== */
.view-classic {
    font-family: var(--font-classic);
}

.view-classic .header-section {
    display: flex;
    align-items: center;
    justify-content: space-between;
    height: 1.5in;
    margin-bottom: 0.2in;
}

.view-classic .header-logo-left {
    position: relative;
    width: 1.17in;
    height: 1.17in;
}

.view-classic .logo-img {
    width: 100%;
    height: 100%;
    object-fit: contain;
}

.view-classic .header-logo-right {
    width: 1.60in;
    height: 1.47in;
}

.view-classic .header-text-block {
    flex: 1;
    text-align: center;
    font-size: 11pt;
    line-height: 1.35;
    font-weight: bold;
    color: #000000;
}

.view-classic .header-text-block .highlight-brgy {
    font-size: 12pt;
}

.view-classic .header-text-block .office-title {
    font-weight: normal;
    margin-top: 2px;
}

/* Title Section */
.view-classic .title-section {
    text-align: center;
    margin-top: 0.2in;
    margin-bottom: 0.4in;
}

.view-classic .cert-title {
    font-family: 'Inter', 'Arial Black', sans-serif;
    font-size: 34pt;
    font-weight: 800;
    color: #124768;
    letter-spacing: -0.01em;
}

/* Body Text Section */
.view-classic .body-section {
    font-size: 12pt;
    line-height: 1.7;
    color: #000000;
}

.view-classic .salutation {
    font-weight: bold;
    margin-bottom: 0.25in;
}

.view-classic .main-paragraph {
    text-align: justify;
    text-indent: 0.5in;
    margin-bottom: 0.25in;
}

.view-classic .secondary-paragraph {
    text-align: justify;
    text-indent: 0.5in;
    margin-bottom: 0.25in;
}

.view-classic .signoff-paragraph {
    text-align: justify;
    text-indent: 0.5in;
    margin-bottom: 0.25in;
}

.view-classic .highlight-text {
    font-weight: bold;
}

/* Applicant + thumbmark block */
.view-classic .applicant-section {
    display: flex;
    justify-content: space-between;
    align-items: flex-start;
    margin-top: 0.3in;
    margin-bottom: 0.15in;
}

.view-classic .applicant-left {
    width: 3.5in;
    font-size: 11pt;
    line-height: 1.7;
}

.view-classic .applicant-right {
    width: 3in;
    display: flex;
    align-items: flex-end;
    justify-content: center;
    padding-bottom: 4px;
}

.view-classic .applicant-sig-line {
    width: 80%;
    height: 1px;
    background: #000000;
    margin-bottom: 4px;
}

.view-classic .applicant-name {
    font-weight: bold;
    font-size: 12pt;
}

.view-classic .applicant-label {
    font-size: 11pt;
    margin-bottom: 8px;
}

.view-classic .cta-line {
    font-weight: bold;
    font-size: 11pt;
}

.view-classic .thumbmark-box {
    display: flex;
    gap: 6px;
    flex-direction: column;
    align-items: center;
    width: 2in;
}

.view-classic .thumbmark-row {
    display: flex;
    gap: 6px;
}

.view-classic .thumb-cell-wrap {
    display: flex;
    flex-direction: column;
    align-items: center;
    gap: 4px;
}

.view-classic .thumb-cell {
    width: 0.9in;
    height: 0.9in;
    border: 1px solid #000;
    display: flex;
    align-items: center;
    justify-content: center;
    font-size: 9pt;
}

.view-classic .thumb-cell-label {
    font-size: 9pt;
    text-align: center;
    width: 0.9in;
}

/* Validity notice */
.view-classic .validity-notice {
    font-size: 9pt;
    font-weight: bold;
    font-style: italic;
    padding: 4px 8px;
    display: inline-block;
    margin-bottom: 0.1in;
    text-align: center;

}

/* Footer & Signatures */
.view-classic .footer-section {
    display: flex;
    justify-content: space-between;
    align-items: flex-end;
    margin-top: 0.3in;
    height: 1.2in;
    padding-bottom: 0.2in;
}

.view-classic .footer-left {
    width: 2.5in;
}

.view-classic .footer-right {
    width: 3.5in;
}

.view-classic .signature-block {
    text-align: center;
}

.view-classic .signature-line {
    width: 80%;
    height: 1px;
    background: #000000;
    margin: 0 auto 8px;
}

.view-classic .signature-name {
    font-weight: bold;
    font-size: 12pt;
}

.view-classic .signature-title {
    font-size: 11pt;
    color: #4b5563;
}

/* Decorative Year Watermark (bottom right) */
.view-classic .decorative-year-watermark {
    position: absolute;
    bottom: 0.3in;
    right: 0.6in;
    font-family: 'Arial Black', sans-serif;
    font-size: 36pt;
    font-weight: 900;
    text-shadow: 2px 2px 0px rgba(192, 192, 192, 0.2);
    background: linear-gradient(90deg,
        #A603AB 0%,
        #E81766 12%,
        #EE3F17 27%,
        #FFFF00 48%,
        #1A8D48 65%,
        #0819FB 79%,
        #A603AB 100%
    );
    -webkit-background-clip: text;
    -webkit-text-fill-color: transparent;
    background-clip: text;
    color: transparent;
    -webkit-print-color-adjust: exact;
    print-color-adjust: exact;
    pointer-events: none;
    z-index: 2;
}

@media print {
    body {
        background: #ffffff !important;
        color: #000000 !important;
        padding: 0 !important;
        margin: 0 !important;
        height: auto !important;
        min-height: auto !important;
    }
    .certificate-paper {
        transform: scale(1) !important;
        box-shadow: none !important;
        margin: 0 !important;
        padding: 0.5in !important;
        width: 8.5in !important;
        height: 11in !important;
        page-break-after: avoid;
        page-break-before: avoid;
        -webkit-print-color-adjust: exact !important;
        print-color-adjust: exact !important;
    }
}

@page {
    size: letter portrait;
    margin: 0;
}

/* Control number (top right, under the header) */
.control-no-block {
    position: absolute;
    top: 1.52in;
    right: 0;
    text-align: right;
    font-size: 9pt;
    line-height: 1.3;
    color: #000000;
    z-index: 4;
}
.control-no-block .cert-control-no { font-weight: bold; font-family: 'Courier New', monospace; }
</style>
</head>
<body>

<div class="certificate-paper view-classic">

    <!-- Background Watermark Layer -->
    <div class="watermark-layer">
        <img src="{{OFFICIAL_SEAL_SRC}}" alt="Barangay Seal Watermark" class="watermark-img">
    </div>

    <!-- Content Canvas -->
    <div class="content-canvas">

        <!-- Header Section -->
        <div class="header-section">
            <div class="header-logo-left">
                <img src="{{BARANGAY_LOGO_SRC}}" alt="Barangay Seal" class="logo-img">
            </div>
            <div class="header-text-block">
                <div>Republic of the Philippines</div>
                <div>Province of {{PROVINCE}}</div>
                <div>Municipality of {{MUNICIPALITY}}</div>
                <div class="highlight-brgy">{{BARANGAY_UPPER}}</div>
                <div class="office-title">OFFICE OF THE PUNONG BARANGAY</div>
            </div>
            <div class="header-logo-right">
                <img src="{{BAGONG_PILIPINAS_LOGO_SRC}}" alt="Bagong Pilipinas" class="logo-img">
            </div>
        </div>

        <!-- Certificate Title -->
        <div class="control-no-block">
            <div>Control No.: {{CONTROL_NO}}</div>
            <div>{{OR_LINE}}</div>
        </div>

        <div class="title-section">
            <h1 class="cert-title">BARANGAY CLEARANCE</h1>
        </div>

        <!-- Body Paragraphs -->
        <div class="body-section">

            <p class="salutation">TO WHOM IT MAY CONCERN,</p>

            <p class="main-paragraph">
                This is to certify that <span class="highlight-text">{{FULL_NAME}}</span>,
                of legal age, {{CIVIL_STATUS}}, a bonafide resident of {{ADDRESS}} {{RESIDENCY_PHRASE}}
                whose signature appears below is personally known to me to be a person
                of good moral character, peaceful and law-abiding citizen of this Barangay;
                and no pending criminal and or derogatory records filed against {{HIM_HER}} as
                of this date.
            </p>

            <p class="signoff-paragraph">
                Issued this <span class="highlight-text">{{DATE_DAY}}{{DATE_SUFFIX}}</span>
                day of <span class="highlight-text">{{DATE_MONTH}}</span>,
                <span class="highlight-text">{{DATE_YEAR}}</span> at {{BARANGAY}},
                {{MUNICIPALITY}}, {{PROVINCE}}, for any legal purposes only.
            </p>

        </div>

        <!-- Applicant info (left) + Captain signature (right) -->
        <div class="applicant-section">
            <div class="applicant-left">
                <div class="applicant-sig-line"></div>
                <div class="applicant-name">{{FULL_NAME}}</div>
                <div class="applicant-label">Applicant Signature</div>
                <div class="cta-line">Com. Tax Cert No. {{CTA_NUMBER}}</div>
                <div class="cta-line">Issued at: {{CTA_ISSUED_AT}}</div>
                <div class="cta-line">Date Issued: {{CTA_DATE_ISSUED}}</div>
                <!-- Thumbmarks directly below Date Issued -->
                <div class="thumbmark-box" style="margin-top:10px; align-items:flex-start;">
                    <div class="thumbmark-row">
                        <div class="thumb-cell-wrap">
                            <div class="thumb-cell"></div>
                            <div class="thumb-cell-label">Left Thumb  </div>
                        </div>
                        <div class="thumb-cell-wrap">
                            <div class="thumb-cell"></div>
                            <div class="thumb-cell-label">Right Thumb</div>
                        </div>
                    </div>
                </div>
            </div>
            <!-- Captain signature block on the right -->
            <div class="applicant-right">
                <div class="signature-block">
                    <img src="{{CHAIRMAN_SIGNATURE_SRC}}" alt="signature" style="display:block;margin:0 auto 4px;max-height:0.6in;max-width:2.4in;object-fit:contain;">
                    <div class="signature-line"></div>
                    <div class="signature-name">{{CAPTAIN_NAME}}</div>
                    <div class="signature-title">Punong Barangay</div>
                </div>
            </div>
        </div>

        <!-- Validity notice -->
        <div class="validity-notice">
            This clearance is valid only for (3) three months from date of issuance.
        </div>

        <!-- Bottom Corner Year Watermark -->
        <div class="decorative-year-watermark">{{CERT_YEAR}}</div>

    </div>
</div>

</body>
</html>