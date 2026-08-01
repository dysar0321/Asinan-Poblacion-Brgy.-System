<!DOCTYPE html>
<html lang="en">
<head>
<meta charset="UTF-8">
<meta name="viewport" content="width=device-width, initial-scale=1.0">
<title>Certification (Live-In Partners)</title>
<style>
:root { --font: 'Century Schoolbook', 'Century Schoolbook L', Georgia, serif; }
* { margin: 0; padding: 0; box-sizing: border-box; }
body { font-family: var(--font); }

.certificate-paper {
    position: relative;
    width: 8.5in; height: 11in;
    min-width: 8.5in; min-height: 11in;
    background: #fff; color: #000;
    padding: 0.5in;
    display: flex; flex-direction: column;
    justify-content: flex-start;
    overflow: hidden;
}
.watermark-layer {
    position: absolute; top: 50%; left: 50%;
    transform: translate(-50%,-50%);
    width: 5.36in; height: 5.15in;
    pointer-events: none; z-index: 1; opacity: 0.2;
}
.watermark-img { width: 100%; height: 100%; object-fit: contain; filter: brightness(1.7) contrast(0.3); }
.content-canvas { position: relative; width: 100%; height: 100%; z-index: 3; display: flex; flex-direction: column; }

.header-section { display: flex; align-items: center; justify-content: space-between; height: 1.4in; margin-bottom: 0.15in; }
.header-logo-left { width: 1.17in; height: 1.17in; }
.header-logo-right { width: 1.60in; height: 1.47in; }
.header-logo-left img, .header-logo-right img { width: 100%; height: 100%; object-fit: contain; }
.header-text-block { flex: 1; text-align: center; font-size: 11pt; font-weight: bold; line-height: 1.35; padding: 0 8px; }
.header-text-block .office-title { font-weight: normal; margin-top: 2px; }

.cert-title { text-align: center; font-size: 11pt; font-weight: bold; text-decoration: underline; margin: 0.2in 0 0.15in; letter-spacing: 1px; }

.body-section { font-size: 11pt; line-height: 1.7; }
.para { text-align: justify; text-indent: 0.5in; margin-bottom: 0.15in; }

.signature-section { margin-top: 0.35in; display: flex; justify-content: flex-end; }
.sig-col { width: 3.2in; text-align: center; }
.sig-slot { height: 0.65in; display: flex; align-items: flex-end; justify-content: center; }
.sig-slot img { max-height: 0.6in; max-width: 2.4in; object-fit: contain; }
.signature-line { width: 80%; height: 1px; background: #000; margin: 0 auto 5px; }
.signature-name { font-weight: bold; font-size: 11pt; }
.signature-title { font-size: 11pt; }

@media print {
    body { background: #fff !important; margin: 0 !important; padding: 0 !important; }
    .certificate-paper { transform: scale(1) !important; box-shadow: none !important; margin: 0 !important; padding: 0.5in !important; width: 8.5in !important; height: 11in !important; page-break-after: avoid; -webkit-print-color-adjust: exact !important; print-color-adjust: exact !important; }
}
@page { size: letter portrait; margin: 0; }
</style>
</head>
<body>
<div class="certificate-paper">
    <div class="watermark-layer">
        <img src="{{OFFICIAL_SEAL_SRC}}" alt="watermark" class="watermark-img">
    </div>
    <div class="content-canvas">

        <div class="header-section">
            <div class="header-logo-left"><img src="{{BARANGAY_LOGO_SRC}}" alt="Barangay Seal"></div>
            <div class="header-text-block">
                <div>Republic of the Philippines</div>
                <div>Province of Zambales</div>
                <div>Municipality of Subic</div>
                <div>{{BARANGAY}}</div>
                <div class="office-title">OFFICE OF THE PUNONG BARANGAY</div>
            </div>
            <div class="header-logo-right"><img src="{{BAGONG_PILIPINAS_LOGO_SRC}}" alt="Bagong Pilipinas"></div>
        </div>

        <div class="cert-title">CERTIFICATION</div>

        <div class="body-section">
            <p class="para">TO WHOM IT MAY CONCERN,</p>

            <p class="para">
                As per record found in this office, this is to certify that
                <strong>{{FULL_NAME}}</strong> and <strong>{{PARTNER_FULL_NAME}}</strong>
                and residing at {{ADDRESS}} both are bonafide resident and law-abiding citizen
                of this community.
            </p>

            <p class="para">
                This certifies that the above-named persons are live in partners since
                {{LIVEIN_SINCE}} up to present.
            </p>

            <p class="para">
                This certification is being issued upon the request of the above said person
                for any legal purposes it may serve.
            </p>

            <p class="para">
                Issued this <strong>{{DATE_DAY}}{{DATE_SUFFIX}}</strong> day of <strong>{{DATE_MONTH}}, {{DATE_YEAR}}</strong>
                at Barangay Asinan Poblacion, Subic Zambales.
            </p>
        </div>

        <div class="signature-section">
            <div class="sig-col">
                <div class="sig-slot">
                    <img src="{{CHAIRMAN_SIGNATURE_SRC}}" alt="signature">
                </div>
                <div class="signature-line"></div>
                <div class="signature-name">{{CAPTAIN_NAME}}</div>
                <div class="signature-title">Punong Barangay</div>
            </div>
        </div>

    </div>
</div>
</body>
</html>
