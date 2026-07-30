<!DOCTYPE html>
<html lang="en">
<head>
<meta charset="UTF-8">
<meta name="viewport" content="width=device-width, initial-scale=1.0">
<title>Oath of Undertaking — First Time Job Seekers</title>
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
    margin-bottom: 0.1in;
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
    margin-top: 0.1in;
    margin-bottom: 0.1in;
}

.view-classic .cert-title {
    font-family: 'Inter', 'Arial Black', sans-serif;
    font-size: 24pt;
    font-weight: 800;
    color: #124768;
    letter-spacing: -0.01em;
    line-height: 1.2;
}

.view-classic .cert-subtitle {
    font-size: 10pt;
    font-weight: bold;
    color: #124768;
    margin-top: 3px;
}

/* Body Text Section — reduced spacing to fit long content */
.view-classic .body-section {
    font-size: 10.5pt;
    line-height: 1.55;
    color: #000000;
    margin-top: 0.1in;
}

.view-classic .intro-paragraph {
    text-align: justify;
    text-indent: 0.5in;
    margin-bottom: 0.1in;
}

.view-classic .signoff-paragraph {
    text-align: justify;
    text-indent: 0.5in;
    margin-top: 0.1in;
    margin-bottom: 0.1in;
}

.view-classic .highlight-text {
    font-weight: bold;
}

/* Bullet list */
.view-classic .undertaking-list {
    list-style: none;
    padding-left: 0;
    margin: 0.08in 0 0.08in 0.3in;
}

.view-classic .undertaking-list li {
    text-align: justify;
    margin-bottom: 0.04in;
    padding-left: 1em;
    text-indent: -1em;
}

/* Two-column signature section */
.view-classic .signature-section {
    display: flex;
    justify-content: space-between;
    align-items: flex-start;
    margin-top: 0.15in;
}

.view-classic .sig-col-left {
    width: 3.2in;
    text-align: center;
}

.view-classic .sig-col-right {
    width: 3.2in;
    text-align: center;
}

.view-classic .sig-label {
    font-size: 11pt;
    font-weight: bold;
    margin-bottom: 4px;
    text-align: left;
}

.view-classic .signature-line {
    width: 80%;
    height: 1px;
    background: #000000;
    margin: 0 auto 6px;
}

.view-classic .signature-name {
    font-weight: bold;
    font-size: 11pt;
}

.view-classic .signature-title {
    font-size: 10pt;
    color: #4b5563;
}

/* Minor/Guardian section */
.view-classic .minor-section {
    margin-top: 0.12in;
    border-top: 1px dashed #9ca3af;
    padding-top: 0.1in;
    font-size: 10pt;
    line-height: 1.6;
}

.view-classic .minor-section-title {
    font-weight: bold;
    font-size: 10.5pt;
    margin-bottom: 6px;
}

.view-classic .minor-blank-line {
    display: inline-block;
    width: 2in;
    border-bottom: 1px solid #000;
    vertical-align: bottom;
    margin: 0 4px;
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
                <div>Province of Zambales</div>
                <div>Municipality of Subic</div>
                <div class="highlight-brgy">BARANGAY ASINAN POBLACION</div>
                <div class="office-title">OFFICE OF THE PUNONG BARANGAY</div>
            </div>
            <div class="header-logo-right">
                <img src="{{BAGONG_PILIPINAS_LOGO_SRC}}" alt="Bagong Pilipinas" class="logo-img">
            </div>
        </div>

        <!-- Certificate Title -->
        <div class="title-section">
            <h1 class="cert-title">OATH OF UNDERTAKING</h1>
            <div class="cert-subtitle">Republic Act 11261 &mdash; First Time Jobseekers Assistance Act</div>
        </div>

        <!-- Body -->
        <div class="body-section">

            <p class="intro-paragraph">
                I, <span class="highlight-text">{{FULL_NAME}}</span>,
                <span class="highlight-text">{{AGE}}</span> years of age, resident of {{ADDRESS}}
                for <span class="highlight-text">{{YEARS_OF_RESIDENCY}}</span> years availing the benefits
                of Republic Act 11261, otherwise known as the First Time Jobseeker Act of 2019, do hereby
                declare, agree and undertake to abide and be bound by the following:
            </p>

            <ul class="undertaking-list">
                <li>&bull;&nbsp; That this is the first time that I will actively look for a job, and therefore requesting that a Barangay Certification be issued in my favor to avail the benefits of the law;</li>
                <li>&bull;&nbsp; That I am aware that the benefit and privilege/s under the said law be valid only for one (1) year from the date that the Barangay Certification is issued;</li>
                <li>&bull;&nbsp; That I can avail the benefit of the law only once;</li>
                <li>&bull;&nbsp; That I understand that my personal information shall be included in the Roster/List of First Time Jobseeker and will not be used for any unlawful purpose;</li>
                <li>&bull;&nbsp; That I will inform and/or report to the Barangay personally, through text or other means, or through my family/relatives once I get employed;</li>
                <li>&bull;&nbsp; That I am not a beneficiary of the Job Start Program under R.A. No. 10869 and other laws that give similar exemptions for the documents or transactions exempted under R.A. No. 11261;</li>
                <li>&bull;&nbsp; That if issued the requested Certification, I will not use the same in any fraud, neither falsify nor help and/or assist in the fabrication of the said certification;</li>
                <li>&bull;&nbsp; That this undertaking is made solely for the purpose of obtaining a Barangay Certification consistent with the objective of R.A. No. 11261 and not for any other purpose; and</li>
                <li>&bull;&nbsp; That I consent to the use of my personal information pursuant to the Data Privacy Act and other applicable laws, rules, and regulations.</li>
            </ul>

            <p class="signoff-paragraph">
                Signed this <span class="highlight-text">{{DATE_DAY}}{{DATE_SUFFIX}}</span>
                day of <span class="highlight-text">{{DATE_MONTH}}</span>,
                <span class="highlight-text">{{DATE_YEAR}}</span> in Office of Punong Barangay
                of Asinan Poblacion Subic, Zambales.
            </p>

        </div>

        <!-- Two-Column Signature Section -->
        <div class="signature-section">

            <!-- Left: Applicant (First Time Job Seeker) -->
            <div class="sig-col-left">
                <div class="sig-label">Signed by:</div>
                <div style="height:0.55in;"></div>
                <div class="signature-line"></div>
                <div class="signature-name">{{FULL_NAME}}</div>
                <div class="signature-title">First Time Jobseeker</div>
            </div>

            <!-- Right: Punong Barangay -->
            <div class="sig-col-right">
                <img src="{{CHAIRMAN_SIGNATURE_SRC}}" alt="Chairman Signature"
                     style="display:block;margin:0 auto 4px;max-height:0.55in;max-width:2.4in;object-fit:contain;">
                <div class="signature-line"></div>
                <div class="signature-name">{{CAPTAIN_NAME}}</div>
                <div class="signature-title">Punong Barangay</div>
            </div>

        </div>

        <!-- Minor / Under-18 Section (always printed) -->
        <div class="minor-section">
            <div class="minor-section-title">For applicants below 18 years of age:</div>
            <p>
                I, <span class="minor-blank-line"></span>, of legal age,
                <span class="minor-blank-line"></span> of the above-named applicant, hereby give my consent
                and affirm that all the information provided above are true and correct.
            </p>
            <br>
            <p>
                Signature of Parent/Guardian: <span class="minor-blank-line" style="width:2.5in;"></span>
                &nbsp;&nbsp; Date: <span class="minor-blank-line" style="width:1.2in;"></span>
            </p>
        </div>

        <!-- Bottom Corner Year Watermark -->
        <div class="decorative-year-watermark">{{CERT_YEAR}}</div>

    </div>
</div>

</body>
</html>
