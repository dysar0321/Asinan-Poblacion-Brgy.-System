<!DOCTYPE html>
<html lang="en">
<head>
<meta charset="UTF-8">
<meta name="viewport" content="width=device-width, initial-scale=1.0">
<title>Business Endorsement Letter</title>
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

.header-section { display: flex; align-items: center; justify-content: space-between; height: 1.4in; margin-bottom: 0.2in; }
.header-logo-left { width: 1.17in; height: 1.17in; }
.header-logo-right { width: 1.60in; height: 1.47in; }
.header-logo-left img, .header-logo-right img { width: 100%; height: 100%; object-fit: contain; }
.header-text-block { flex: 1; text-align: center; font-size: 11pt; font-weight: bold; line-height: 1.35; padding: 0 8px; }
.header-text-block .office-title { font-weight: normal; margin-top: 2px; }

.body-section { font-size: 11pt; line-height: 1.7; }

.date-line { text-align: right; margin-bottom: 0.25in; font-size: 11pt; }

.addressee-block { margin-bottom: 0.25in; font-size: 11pt; line-height: 1.5; }

.salutation { margin-bottom: 0.2in; font-size: 11pt; }

.para { text-align: justify; margin-bottom: 0.15in; font-size: 11pt; }

/* Business info table */
.biz-table {
    width: 100%;
    margin: 0.15in 0 0.15in 0.5in;
    font-size: 11pt;
    border-collapse: collapse;
    border: none !important;
}

.biz-table tr:hover,
.biz-table td:hover {
    background-color: transparent !important;
}

.biz-table tr {
    border: none !important;
}

.biz-table td {
    padding: 3px 20px 3px 0;
    vertical-align: top;
    border: none !important;
}

.biz-table td:first-child {
    font-weight: bold;
    white-space: nowrap;
    width: 1.8in;
}
.closing-block { margin-top: 0.25in; font-size: 11pt; }

.signature-section { margin-top: 0.3in; }
.sig-col { width: 3.2in; }
.sig-slot { height: 0.65in; display: flex; align-items: flex-end; justify-content: flex-start; }
.sig-slot img { max-height: 0.6in; max-width: 2.4in; object-fit: contain; }
.signature-line { width: 80%; height: 1px; background: #000; margin: 0 0 5px 0; }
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

        <div class="body-section">

            <div class="date-line">Date: {{DATE_MONTH}} {{DATE_DAY}}, {{DATE_YEAR}}</div>

            <div class="addressee-block">
                <strong>{{ADDRESSEE_NAME}}</strong><br>
                {{ADDRESSEE_TITLE}}<br>
                Subic, Zambales
            </div>

            <div class="salutation">Dear Ma'am</div>

            <div class="salutation">Good Day!</div>

            <p class="para">
                Respectfully endorsing to your good office an applicant for
                <strong>{{ENDORSEMENT_PURPOSE}}</strong>, who has complied with the requirements
                prescribed by this office, which will operate at <strong>Barangay Asinan Poblacion</strong> with
                the following information:
            </p>

            <table class="biz-table">
                <tr>
                    <td><strong>Business Name:</strong></td>
                    <td><strong>{{BUSINESS_NAME}}</strong></td>
                </tr>
                <tr>
                    <td><strong>Owner/CEO:</strong></td>
                    <td><strong>{{FULL_NAME}}</strong></td>
                </tr>
                <tr>
                    <td><strong>Address:</strong></td>
                    <td><strong>{{ADDRESS}}</strong></td>
                </tr>
                <tr>
                    <td><strong>Type of Business:</strong></td>
                    <td><strong>{{BUSINESS_TYPE}}</strong></td>
                </tr>
            </table>

            <p class="para">Hoping that you may accommodate their application.</p>

            <p class="para">Thank You very much and more power</p>

            <div class="closing-block">Very Truly Yours,</div>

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
