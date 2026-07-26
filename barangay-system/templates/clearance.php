<!DOCTYPE html>
<html lang="en">
<head>
<meta charset="UTF-8">
<style>
  body { font-family: Arial, sans-serif; font-size: 12pt; margin: 0; padding: 0; color: #000; }
  .page { width: 210mm; min-height: 297mm; margin: 0 auto; padding: 20mm 25mm; box-sizing: border-box; position: relative; }
  .header { text-align: center; margin-bottom: 10px; }
  .header img.logo { width: 80px; height: 80px; object-fit: contain; }
  .header h1 { font-size: 13pt; font-weight: bold; margin: 4px 0; text-transform: uppercase; }
  .header h2 { font-size: 11pt; margin: 2px 0; }
  .header p  { font-size: 9pt; margin: 1px 0; }
  .divider   { border-top: 2px solid #000; margin: 8px 0; }
  .cert-title { text-align: center; font-size: 16pt; font-weight: bold; letter-spacing: 2px; margin: 18px 0 8px; text-decoration: underline; text-transform: uppercase; }
  .cert-subtitle { text-align: center; font-size: 10pt; margin-bottom: 20px; }
  .body-text { line-height: 1.8; font-size: 12pt; text-align: justify; margin-bottom: 14px; }
  .body-text strong { text-decoration: underline; }
  .purpose-line { font-style: italic; }
  .signature-block { margin-top: 40px; }
  .sig-line { display: inline-block; width: 220px; border-top: 1px solid #000; text-align: center; font-size: 10pt; }
  .sig-name { font-weight: bold; font-size: 11pt; }
  .sig-title { font-size: 9pt; }
  .seal-area { position: absolute; bottom: 30mm; left: 25mm; }
  .seal-area img { width: 80px; height: 80px; opacity: 0.7; }
  .cert-number { text-align: right; font-size: 9pt; color: #555; margin-bottom: 6px; }
  @media print { body { -webkit-print-color-adjust: exact; } }
</style>
</head>
<body>
<div class="page">

  <div class="cert-number">No. {{CERT_TYPE[0]}}-{{CERT_YEAR}}-{{CERT_NUMBER}}</div>

  <div class="header">
    {{BARANGAY_LOGO}}
    <p>Republic of the Philippines</p>
    <p>Province of Zambales &bull; City/Municipality of Olongapo</p>
    <h1>Barangay {{BARANGAY}}</h1>
    <h2>Office of the Barangay Captain</h2>
  </div>

  <div class="divider"></div>

  <div class="cert-title">Barangay Clearance</div>
  <div class="cert-subtitle">To Whom It May Concern:</div>

  <div class="body-text">
    <p>This is to certify that <strong>{{FULL_NAME}}</strong>, {{AGE}} years of age, {{SEX}},
    {{CIVIL_STATUS}}, a resident of {{ADDRESS}}, {{BARANGAY}}, is personally known to
    this office and has no derogatory record on file.</p>

    <p>This clearance is issued upon the request of the above-named person for the purpose of
    <span class="purpose-line"><strong>{{PURPOSE}}</strong></span>
    and for whatever legal purpose it may serve.</p>
  </div>

  <div class="body-text">
    Issued this <strong>{{DATE}}</strong> at Barangay {{BARANGAY}}.
  </div>

  <div class="signature-block">
    <div style="float:right; text-align:center; margin-right:20px;">
      {{CHAIRMAN_SIGNATURE}}
      <div class="sig-line">
        <div class="sig-name">{{CAPTAIN_NAME}}</div>
        <div class="sig-title">Barangay Captain</div>
      </div>
    </div>
    <div style="clear:both;"></div>
  </div>

  <div class="seal-area">{{OFFICIAL_SEAL}}</div>

</div>
</body>
</html>
