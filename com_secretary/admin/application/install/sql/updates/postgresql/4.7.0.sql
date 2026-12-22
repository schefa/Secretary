-- Secretary 4.7.0
--
-- The e-mail templates that come with Secretary still explained where to get
-- a PDF reader. Only those still as they came are changed: a template someone
-- edited stays as it is. Can run again: afterwards no template matches.

UPDATE "#__secretary_templates" SET "text" = 'Guten Tag {contact-gender} {contact-lastname},<br><br>im Anhang erhalten Sie Ihre {document-title} vom {created}.<br><br>Bei Fragen stehe ich Ihnen gerne zur Verfügung.<br><br>Mit freundlichen Grüßen<br><br>{user-name}<br>{address}' WHERE "extension" = 'documents' AND "text" = 'Guten Tag {contact-gender} {contact-lastname},<br><br>anbei übersende ich Ihnen Ihre {document-title} vom {created}.<br><br>Ihre {document-title} liegt im PDF-Format vor. Um die {document-title} zu lesen oder auszudrucken, benötigen Sie das Programm Acrobat Reader von Adobe, welches Sie kostenlos über diesen Link herunterladen können: https://get.adobe.com/de/reader/<br><br>mit freundlichen Grüßen<br><br>{user-name}<br>{address}';
UPDATE "#__secretary_templates" SET "text" = 'Guten Tag {contact-gender} {contact-lastname},<br><br>im Anhang erhalten Sie das {document-title} für Ihren Auftrag: {title}.<br><br>Bei Fragen stehe ich Ihnen gerne zur Verfügung.<br><br>Mit freundlichen Grüßen<br><br>{user-name}<br>{address}' WHERE "extension" = 'documents' AND "text" = 'Guten Tag {contact-gender} {contact-lastname},<br><br>anbei übersende ich Ihnen ein {document-title} für Ihren Auftrag: {title}.<br><br>Das {document-title} liegt im PDF-Format vor. Um es zu lesen oder auszudrucken, benötigen Sie das Programm Acrobat Reader von Adobe, welches Sie kostenlos über diesen Link herunterladen können: https://get.adobe.com/de/reader/<br><br>mit freundlichen Grüßen<br><br>{user-name}<br>{address}';

-- Templates in more than one language: a template can be the translation of
-- another one. A new document, contact or product takes, of the template its
-- category names and that template's translations, the one in the language
-- of the user. Can run again: the column exists then.
ALTER TABLE "#__secretary_templates" ADD COLUMN IF NOT EXISTS "translation_of" INTEGER DEFAULT 0 NOT NULL;

-- New templates continue after the highest id. The install script gave the
-- templates that come with Secretary their ids without moving the sequence
-- on, so it still started at 1.
SELECT setval('#__secretary_templates_id_seq', (SELECT MAX("id") FROM "#__secretary_templates"));

-- The templates that come with Secretary in English, each a translation of
-- its German one, and only of one still as it came (its text unchanged, no
-- header or footer added): the English one would otherwise take the place of
-- a template the site made its own. Each takes the section, status, paper and
-- styles of its German one. Can run again: a template that has its English
-- translation gets no second one.
INSERT INTO "#__secretary_templates" ("asset_id", "business", "extension", "state", "catid", "title", "text", "header", "footer", "css", "dpi", "format", "margins", "fields", "checked_out", "language", "translation_of")
SELECT 0, "business", "extension", "state", "catid", 'COM_SECRETARY_INVOICE', '<div id="table-print">

<table class="table no-border">
  <tbody>
  	<tr>
      <td>{address}</td>
      <td class="text-right">{logo}</td>
    </tr>
  </tbody>
</table>

<div class="slogan text-center">{slogan}</div>
<h3 class="title">{document-title}</h3>
  
<table class="table no-border">
  <tbody>
  	<tr>
      <td rowspan="3">
        <div>{contact-gender} {contact-firstname} {contact-lastname}</div>
        <div>{contact-street}</div>
        <div>{contact-zip} {contact-location}</div>
      </td>
      <td class="text-right" height="15" width="60">No.:</td>
      <td class="text-right" height="15" width="80">{nr}</td>
    </tr>
    
    <tr>
      <td class="text-right" height="15" width="60">Date:</td>
      <td class="text-right" height="15" width="80">{created}</td>
    </tr>
    
    <tr>
      <td colspan="2"> </td>
    </tr>
    
    <tr>
      <td colspan="2">  <div class="auftrag">Your order: {title}</div> </td>
    </tr>
    
  </tbody>
</table>
  
<table class="table table-items">
  <thead>
    <tr>
      <th colspan="2">Quantity</th>
      <th>Description</th>
      <th>Unit price</th>
      <th>Amount</th>
    </tr>
  </thead>
  
  <tbody>
    {item_start}
    <tr>
      <td class="item-quantity">{item_quantity}</td>
      <td class="item-entity">{item_entity}</td>
      <td class="item-title">{item_title}<br />{item_desc}</td>
      <td class="item-price">{item_price}</td>
      <td class="item-total">{item_total}</td>
   </tr>
    {item_end}
  </tbody>
  
</table>

<table class="table no-border">
  <tbody>
  <tr>
	<td>{note}</td>

	<td class="text-right">
	<table class="table no-border summary">
		<tbody>
          
          <tr class="border-bottom">
            <td height="20" class="border-bottom">Total</td>
            <td height="20" width="100" class="border-bottom text-right">{total} {currency}</td>
          </tr>

          <tr>
            <td>Net</td>
            <td class="text-right">{subtotal} {currency}</td>
          </tr>

         {taxtotal_start}
         <tr>
            <td>{taxtotal_percent}% VAT</td>
            <td class="text-right">{taxtotal_value}</td>
         </tr>
        {taxtotal_end}

        </tbody>
	</table>
	</td>
  </tr>
  </tbody>
</table>

<h4 class="footer-title"></h4>
<table class="table no-border">
  <tbody>
    <tr>
      <td style="width: 33%;" valign="top"></td>
      <td style="width: 33%;" valign="top"></td>
      <td style="width: 33%;" valign="top"></td>
    </tr>
  </tbody>
</table>
</div>', "header", "footer", "css", "dpi", "format", "margins", "fields", 0, 'en-GB', "id"
FROM "#__secretary_templates" WHERE "id" = 1 AND "language" = 'de-DE' AND md5("text") = '35799542517f97676c7eaf56f2fc7ffe' AND COALESCE("header", '') = '' AND COALESCE("footer", '') = '' AND NOT EXISTS (SELECT 1 FROM "#__secretary_templates" "t" WHERE "t"."translation_of" = 1 AND "t"."language" = 'en-GB');
INSERT INTO "#__secretary_templates" ("asset_id", "business", "extension", "state", "catid", "title", "text", "header", "footer", "css", "dpi", "format", "margins", "fields", "checked_out", "language", "translation_of")
SELECT 0, "business", "extension", "state", "catid", 'COM_SECRETARY_QUOTE', '<div id="table-print">
<table class="table no-border">
  <tbody>
  	<tr>
      <td>{address}</td>
      <td class="text-right">{logo}</td>
    </tr>
  </tbody>
</table>

  <div class="slogan text-center">{slogan}</div>
  
  <h3 class="title">{document-title}</h3>
  
<table class="table no-border">
  <tbody>
  	<tr>
      <td width="100">Quote for</td>
      <td>
        {contact-gender} {contact-firstname} {contact-lastname}, {contact-street}, {contact-zip} {contact-location}
      </td>
      <td class="text-right" height="15" width="60">Date:</td>
      <td class="text-right" height="15" width="80">{created}</td>
    </tr>
    {title}
    
    <tr>
      <td>Project</td>
      <td>{title}</td>
      <td> </td>
      <td> </td>
    </tr>
    
  </tbody>
</table>

<table class="table table-items">
  
  <thead>
    <tr>
      <th colspan="2">Quantity</th>
      <th>Description</th>
      <th>Unit price</th>
      <th>Amount</th>
    </tr>
  </thead>
  
  <tbody>
    {item_start}
    <tr>
      <td class="item-quantity">{item_quantity}</td>
      <td class="item-entity">{item_entity}</td>
      <td class="item-title">{item_title}<br />{item_desc}</td>
      <td class="item-price">{item_price}</td>
      <td class="item-total">{item_total}</td>
   </tr>
    {item_end}
  </tbody>
  
</table>

<table class="table no-border summary">
  <tbody>
  <tr>
	<td>Thank you for your enquiry.
        <br />If you have any questions, please do not hesitate to contact us.
        <br /><br />Kind regards
        <br /><br /><br /><br />
    </td>

	<td class="text-right">
	<table class="table no-border">
		<tbody>
          
          <tr class="border-bottom">
            <td height="20" class="border-bottom">Total</td>
            <td height="20" width="100" class="border-bottom text-right">{total} {currency}</td>
          </tr>

          <tr>
            <td>Net</td>
            <td class="text-right">{subtotal} {currency}</td>
          </tr>

         {taxtotal_start}
         <tr>
            <td>{taxtotal_percent}% VAT</td>
            <td class="text-right">{taxtotal_value}</td>
         </tr>
        {taxtotal_end}

        </tbody>
	</table>
	</td>
  
  </tr>
  </tbody>
</table>
  
  
  
<h4 class="footer-title"></h4>

<table class="table no-border">
  <tbody>
    <tr>
      <td style="width: 33%;"></td>
      <td style="width: 33%;"></td>
      <td style="width: 33%;" valign="top"></td>
    </tr>
  </tbody>
</table>
</div>', "header", "footer", "css", "dpi", "format", "margins", "fields", 0, 'en-GB', "id"
FROM "#__secretary_templates" WHERE "id" = 2 AND "language" = 'de-DE' AND md5("text") = '18a4144de10e4d7452c16cad3dfdf12b' AND COALESCE("header", '') = '' AND COALESCE("footer", '') = '' AND NOT EXISTS (SELECT 1 FROM "#__secretary_templates" "t" WHERE "t"."translation_of" = 2 AND "t"."language" = 'en-GB');
INSERT INTO "#__secretary_templates" ("asset_id", "business", "extension", "state", "catid", "title", "text", "header", "footer", "css", "dpi", "format", "margins", "fields", "checked_out", "language", "translation_of")
SELECT 0, "business", "extension", "state", "catid", 'COM_SECRETARY_INVOICE_W_DISCOUNT', '<div id="table-print">
<table class="table no-border">
  <tbody>
  	<tr>
      <td>{address}</td>
      <td class="text-right">{logo}</td>
    </tr>
  </tbody>
</table>

<div class="slogan text-center">{slogan}</div>
  
<h3 class="title">{document-title}</h3>
  
<table class="table no-border">
  <tbody>
  	<tr>
      <td rowspan="3">
        <div>{contact-gender} {contact-firstname} {contact-lastname}</div>
        <div>{contact-street}</div>
        <div>{contact-zip} {contact-location}</div>
      </td>
      <td class="text-right" height="15" width="60">No.:</td>
      <td class="text-right" height="15" width="80">{nr}</td>
    </tr>
    <tr>
      <td class="text-right" height="15" width="60">Date:</td>
      <td class="text-right" height="15" width="80">{created}</td>
    </tr>
    <tr>
      <td colspan="2"> </td>
    </tr>
    <tr>
      <td colspan="2"> <div class="auftrag">Your order: {title}</div> </td>
    </tr>
    
  </tbody>
</table>
  
<table class="table table-items">
  
  <thead>
    <tr>
      <th colspan="2">Quantity</th>
      <th>Description</th>
      <th>Unit price</th>
      <th>Amount</th>
    </tr>
  </thead>
  
  <tbody>
    {item_start}
    <tr>
      <td class="item-quantity">{item_quantity}</td>
      <td class="item-entity">{item_entity}</td>
      <td class="item-title">{item_title}<br />{item_desc}</td>
      <td class="item-price">{item_price}</td>
      <td class="item-total">{item_total}</td>
   </tr>
    {item_end}
  </tbody>
  
</table>

<table class="table no-border">
  <tbody>
  <tr>
	<td>{note}</td>

	<td class="text-right">
	<table class="table no-border summary">
		<tbody>
          
          <tr>
            <td>Discount</td>
            <td class="text-right">- {discount} {currency}</td>
          </tr>
          
          <tr class="border-bottom">
            <td height="20" class="border-bottom">Total</td>
            <td height="20" width="100" class="border-bottom text-right">{total} {currency}</td>
          </tr>

          <tr>
            <td>Net</td>
            <td class="text-right">{subtotal} {currency}</td>
          </tr>

         {taxtotal_start}
         <tr>
            <td>{taxtotal_percent}% VAT</td>
            <td class="text-right">{taxtotal_value}</td>
         </tr>
        {taxtotal_end}

        </tbody>
	</table>
	</td>
  
  </tr>
  </tbody>
</table>

<h4 class="footer-title"></h4>
<table class="table no-border">
  <tbody>
    <tr>
      <td style="width: 33%;" valign="top"></td>
      <td style="width: 33%;" valign="top"></td>
      <td style="width: 33%;" valign="top"></td>
    </tr>
  </tbody>
</table>
  
</div>', "header", "footer", "css", "dpi", "format", "margins", "fields", 0, 'en-GB', "id"
FROM "#__secretary_templates" WHERE "id" = 3 AND "language" = 'de-DE' AND md5("text") = '10f8190f4608d59add4d27236a3f45a4' AND COALESCE("header", '') = '' AND COALESCE("footer", '') = '' AND NOT EXISTS (SELECT 1 FROM "#__secretary_templates" "t" WHERE "t"."translation_of" = 3 AND "t"."language" = 'en-GB');
INSERT INTO "#__secretary_templates" ("asset_id", "business", "extension", "state", "catid", "title", "text", "header", "footer", "css", "dpi", "format", "margins", "fields", "checked_out", "language", "translation_of")
SELECT 0, "business", "extension", "state", "catid", 'COM_SECRETARY_CORRESPONDENCE', '<table style="height: 24px; width: 100%;">
<tbody>
<tr>
<td> <span style="text-align: left;">{address}</span></td>
<td style="text-align: right;"> {logo}</td>
</tr>
</tbody>
</table>
<p> </p>
<p> </p>
<p>Salutation</p>
<p>Address</p>
<p style="text-align: right;">{created}</p>
<p style="text-align: center;"><span style="text-align: center;"><strong>{title}</strong></span></p>
<p> </p>
<p>Text</p>
<p> </p>
<p>Kind regards</p>
<p> </p>
<p> </p>', "header", "footer", "css", "dpi", "format", "margins", "fields", 0, 'en-GB', "id"
FROM "#__secretary_templates" WHERE "id" = 4 AND "language" = 'de-DE' AND md5("text") = 'c2a99dc5c6424dc417043963e4293093' AND COALESCE("header", '') = '' AND COALESCE("footer", '') = '' AND NOT EXISTS (SELECT 1 FROM "#__secretary_templates" "t" WHERE "t"."translation_of" = 4 AND "t"."language" = 'en-GB');
INSERT INTO "#__secretary_templates" ("asset_id", "business", "extension", "state", "catid", "title", "text", "header", "footer", "css", "dpi", "format", "margins", "fields", "checked_out", "language", "translation_of")
SELECT 0, "business", "extension", "state", "catid", 'Contact form', '<h2>Contact</h2>

<div class="contact">
  <table>
    <tr>
    	<td>{contact-category-title}</td>
    </tr>
    <tr>
    	<td>{contact-firstname} {contact-lastname}</td>
    </tr>
    <tr>
    	<td>{contact-street}</td>
    </tr>
    <tr>
    	<td>{contact-zip} {contact-location}</td>
    </tr>
  </table>
</div>

<hr />

{form-start}
<div class="form">
  <table>
    <tr>
    	<td>{form-standard-name-label title=Your name}</td>
    	<td>{form-standard-name}</td>
    </tr>
    <tr>
    	<td>{form-standard-email-label title=Email}</td>
    	<td>{form-standard-email}</td>
    </tr>
    <tr>
    	<td>Your phone number</td>
    	<td>{form-field-phone}</td>
    </tr>
    <tr>
    	<td>{form-standard-subject-label title=Subject}</td>
    	<td>{form-standard-subject}</td>
    </tr>
    <tr>
    	<td valign="top">{form-standard-text-label title=Message}</td>
    	<td>{form-standard-text}</td>
    </tr>
    <tr>
    	<td>Send me a copy</td>
    	<td>{form-standard-copy}</td>
    </tr>
    <tr>
    	<td></td>
    	<td>{form-standard-send}</td>
    </tr>
  </table>
</div>
{form-end}
', "header", "footer", "css", "dpi", "format", "margins", "fields", 0, 'en-GB', "id"
FROM "#__secretary_templates" WHERE "id" = 5 AND "language" = 'de-DE' AND md5("text") = '2e98eab3aee0f6b69d17ef13b54e5f32' AND COALESCE("header", '') = '' AND COALESCE("footer", '') = '' AND NOT EXISTS (SELECT 1 FROM "#__secretary_templates" "t" WHERE "t"."translation_of" = 5 AND "t"."language" = 'en-GB');
INSERT INTO "#__secretary_templates" ("asset_id", "business", "extension", "state", "catid", "title", "text", "header", "footer", "css", "dpi", "format", "margins", "fields", "checked_out", "language", "translation_of")
SELECT 0, "business", "extension", "state", "catid", 'Your {document-title} dated {created}', 'Dear {contact-gender} {contact-lastname},<br><br>please find attached your {document-title} dated {created}.<br><br>If you have any questions, please do not hesitate to contact me.<br><br>Kind regards<br><br>{user-name}<br>{address}', "header", "footer", "css", "dpi", "format", "margins", "fields", 0, 'en-GB', "id"
FROM "#__secretary_templates" WHERE "id" = 6 AND "language" = 'de-DE' AND md5("text") = '310dc283cc4fec88f7746509a69d5b3b' AND COALESCE("header", '') = '' AND COALESCE("footer", '') = '' AND NOT EXISTS (SELECT 1 FROM "#__secretary_templates" "t" WHERE "t"."translation_of" = 6 AND "t"."language" = 'en-GB');
INSERT INTO "#__secretary_templates" ("asset_id", "business", "extension", "state", "catid", "title", "text", "header", "footer", "css", "dpi", "format", "margins", "fields", "checked_out", "language", "translation_of")
SELECT 0, "business", "extension", "state", "catid", '{document-title} dated {created}', 'Dear {contact-gender} {contact-lastname},<br><br>please find attached our {document-title} for {title}.<br><br>If you have any questions, please do not hesitate to contact me.<br><br>Kind regards<br><br>{user-name}<br>{address}', "header", "footer", "css", "dpi", "format", "margins", "fields", 0, 'en-GB', "id"
FROM "#__secretary_templates" WHERE "id" = 7 AND "language" = 'de-DE' AND md5("text") = 'b6d8e58205c547a2ef974095834a3e78' AND COALESCE("header", '') = '' AND COALESCE("footer", '') = '' AND NOT EXISTS (SELECT 1 FROM "#__secretary_templates" "t" WHERE "t"."translation_of" = 7 AND "t"."language" = 'en-GB');
INSERT INTO "#__secretary_templates" ("asset_id", "business", "extension", "state", "catid", "title", "text", "header", "footer", "css", "dpi", "format", "margins", "fields", "checked_out", "language", "translation_of")
SELECT 0, "business", "extension", "state", "catid", 'Payment reminder', '<div id="table-print">

<table class="table no-border">
  <tbody>
  	<tr>
      <td>{address}</td>
      <td class="text-right">{logo}</td>
    </tr>
  </tbody>
</table>

<div class="slogan text-center">{slogan}</div>
<h3 class="title">{document-title}</h3>
 
<table class="table no-border">
  <tbody>
  	<tr>
      <td rowspan="3">
        <div>{contact-gender} {contact-firstname} {contact-lastname}</div>
        <div>{contact-street}</div>
        <div>{contact-zip} {contact-location}</div>
      </td>
      <td class="text-right" height="15" width="60">No.:</td>
      <td class="text-right" height="15" width="80">{nr}</td>
    </tr>
    
    <tr>
      <td class="text-right" height="15" width="60">Date:</td>
      <td class="text-right" height="15" width="80">{created}</td>
    </tr>
  </tbody>
</table>
<br />
Dear {contact-gender} {contact-lastname},<br /><br />we have not yet received payment of the amount below.<br /><br />

<table class="table no-border summary">
          <tr class="border-bottom">
            <td height="20">Invoice no.</td>
            <td height="20">Title</td>
            <td height="20">Date</td>
            <td height="20">Due date</td>
            <td height="20">Amount</td>
          </tr>

{item_doc_start}
    <tr>
      <td class="item-nr">{item_doc_nr}</td>
      <td class="item-title">{item_doc_title}</td>
      <td class="item-created">{item_doc_created}</td>
      <td class="item-deadline">{item_doc_deadline}</td>
      <td class="item-total">{item_doc_total}</td>
   </tr>
{item_doc_end}

</table>
<br />
<table class="table no-border summary">
  <tr>
    <td class="text-right">Total: <strong>{total}</strong> {currency}</td>
  </tr>
</table>

<br />
Please transfer the outstanding amount of <strong>{total} {currency}</strong> to one of our accounts by {deadline}. If you have already paid the invoice, thank you, and please disregard this letter.
<br /><br />
Kind regards
<br /><br />
{user-name}

<h4 class="footer-title"></h4>
<table class="table no-border">
  <tbody>
    <tr>
      <td style="width: 33%;" valign="top"></td>
      <td style="width: 33%;" valign="top"></td>
      <td style="width: 33%;" valign="top"></td>
    </tr>
  </tbody>
</table>
</div>', "header", "footer", "css", "dpi", "format", "margins", "fields", 0, 'en-GB', "id"
FROM "#__secretary_templates" WHERE "id" = 8 AND "language" = 'de-DE' AND md5("text") = 'cbec3e1efafcf0b1fff30cb5da5ef5c2' AND COALESCE("header", '') = '' AND COALESCE("footer", '') = '' AND NOT EXISTS (SELECT 1 FROM "#__secretary_templates" "t" WHERE "t"."translation_of" = 8 AND "t"."language" = 'en-GB');
INSERT INTO "#__secretary_templates" ("asset_id", "business", "extension", "state", "catid", "title", "text", "header", "footer", "css", "dpi", "format", "margins", "fields", "checked_out", "language", "translation_of")
SELECT 0, "business", "extension", "state", "catid", 'Payment reminder with fee', '<div id="table-print">

<table class="table no-border">
  <tbody>
  	<tr>
      <td>{address}</td>
      <td class="text-right">{logo}</td>
    </tr>
  </tbody>
</table>

<div class="slogan text-center">{slogan}</div>
<h3 class="title">{document-title}</h3>
 
<table class="table no-border">
  <tbody>
  	<tr>
      <td rowspan="3">
        <div>{contact-gender} {contact-firstname} {contact-lastname}</div>
        <div>{contact-street}</div>
        <div>{contact-zip} {contact-location}</div>
      </td>
      <td class="text-right" height="15" width="60">No.:</td>
      <td class="text-right" height="15" width="80">{nr}</td>
    </tr>
    
    <tr>
      <td class="text-right" height="15" width="60">Date:</td>
      <td class="text-right" height="15" width="80">{created}</td>
    </tr>
  </tbody>
</table>
<br />
Dear {contact-gender} {contact-lastname},<br /><br />we have not yet received payment of the amount below.<br /><br />

<table class="table no-border summary">
          <tr class="border-bottom">
            <td height="20">Invoice no.</td>
            <td height="20">Title</td>
            <td height="20">Date</td>
            <td height="20">Due date</td>
            <td height="20">Amount</td>
          </tr>

{item_doc_start}
    <tr>
      <td class="item-nr">{item_doc_nr}</td>
      <td class="item-title">{item_doc_title}</td>
      <td class="item-created">{item_doc_created}</td>
      <td class="item-deadline">{item_doc_deadline}</td>
      <td class="item-total">{item_doc_total}</td>
   </tr>
{item_doc_end}

</table>
<br />
<table class="table no-border summary">
          <tr class="border-bottom">
            <td height="20" colspan="2">Additional costs</td>
          </tr>
{item_start}
<tr>
  <td>{item_title}</td>
  <td>{item_total}</td>
</tr>
{item_end}
</table>
<br />
<table class="table no-border summary">
  <tr>
    <td class="text-right">Total: <strong>{total}</strong> {currency}</td>
  </tr>
</table>

<br />
Please transfer the outstanding amount of <strong>{total} {currency}</strong> to one of our accounts by {deadline}. If you have already paid the invoice, thank you, and please disregard this letter.
<br /><br />
Kind regards
<br /><br />
{user-name}

<h4 class="footer-title"></h4>
<table class="table no-border">
  <tbody>
    <tr>
      <td style="width: 33%;" valign="top"></td>
      <td style="width: 33%;" valign="top"></td>
      <td style="width: 33%;" valign="top"></td>
    </tr>
  </tbody>
</table>
</div>', "header", "footer", "css", "dpi", "format", "margins", "fields", 0, 'en-GB', "id"
FROM "#__secretary_templates" WHERE "id" = 9 AND "language" = 'de-DE' AND md5("text") = '3f7e972462c02df3a8f1f7d146453256' AND COALESCE("header", '') = '' AND COALESCE("footer", '') = '' AND NOT EXISTS (SELECT 1 FROM "#__secretary_templates" "t" WHERE "t"."translation_of" = 9 AND "t"."language" = 'en-GB');

-- The map service: none unless the site chooses one. A site that never chose
-- one keeps Google Maps if it has its key (the only service before 4.6.0) and
-- has none otherwise. Can run again: afterwards every site has one.
UPDATE "#__secretary_settings" SET "params" = CAST(CAST("params" AS jsonb) || jsonb_build_object('mapProvider', CASE WHEN COALESCE(CAST("params" AS jsonb) ->> 'gMapsAPI', '') <> '' THEN 'google' ELSE 'none' END) AS text)
WHERE "id" = 1 AND CAST("params" AS jsonb) -> 'mapProvider' IS NULL;
