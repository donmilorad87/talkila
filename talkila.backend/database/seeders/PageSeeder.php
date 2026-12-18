<?php

namespace Database\Seeders;

use App\Models\Pages;
use Illuminate\Database\Seeder;

class PageSeeder extends Seeder
{
    /**
     * Run the database seeds.
     *
     * @return void
     */
    public function run()
    {
        $pages = [
            //             [
            //                 'id'         => 1,
            //                 'title'      => 'Privacy Policy',
            //                 'slug'       => 'privacy-policy',
            //                 'body'       => '<h1><strong>Datenschutzerkl&auml;rung</strong></h1>
            //                                 <h2>Begriffsbestimmung</h2>
            //                                 <p><span style="font-weight: 400;">Nach Art. 4 Nr. 1 DSGVO sind personenbezogene Daten alle Informationen, die sich auf eine identifizierte oder identifizierbare nat&uuml;rliche Person beziehen; als identifizierbar wird eine nat&uuml;rliche Person angesehen, die direkt oder indirekt, insbesondere mittels Zuordnung zu einer Kennung wie einem Namen, zu einer Kennnummer, zu Standortdaten, zu einer Online-Kennung oder zu einem oder mehreren besonderen Merkmalen identifiziert werden kann, die Ausdruck der physischen, physiologischen, genetischen, psychischen, wirtschaftlichen, kulturellen oder sozialen Identit&auml;t dieser nat&uuml;rlichen Person sind.</span></p>
            //                                 <p><span style="font-weight: 400;">Nach Art. 4 Nr. 2 DSGVO bezeichnet der Ausdruck "Verarbeitung" jeden mit oder ohne Hilfe automatisierter Verfahren ausgef&uuml;hrten Vorgang oder jede solche Vorgangsreihe im Zusammenhang mit personenbezogenen Daten wie das Erheben, das Erfassen, die Organisation, das Ordnen, die Speicherung, die Anpassung oder Ver&auml;nderung, das Auslesen, das Abfragen, die Verwendung, die Offenlegung durch &Uuml;bermittlung, Verbreitung oder eine andere Form der Bereitstellung, den Abgleich oder die Verkn&uuml;pfung, die Einschr&auml;nkung, das L&ouml;schen oder die Vernichtung;</span></p>
            //                                 <p><span style="font-weight: 400;">Verantwortlicher</span></p>
            //                                 <p><span style="font-weight: 400;">romic WebConsulting<br /></span><span style="font-weight: 400;">Berlinerstra&szlig;e 1b<br /></span><span style="font-weight: 400;">50259 Pulheim</span></p>
            //                                 <p>&nbsp;</p>
            //                                 <p><span style="font-weight: 400;">Gesch&auml;ftsf&uuml;hrer:<br /></span><span style="font-weight: 400;">Jurica Romic<br /></span><span style="font-weight: 400;">Email: jure@talkila.com</span></p>
            //                                 <p>&nbsp;</p>
            //                                 <h2>Arten von verarbeiteten Daten</h2>
            //                                 <ul>
            //                                 <li><span style="font-weight: 400;">Stamm-/Bestandsdaten (Name, Adresse, etc.)</span></li>
            //                                 <li><span style="font-weight: 400;">Kontaktdaten (E-Mail, Telefonnummer, etc.).</span></li>
            //                                 <li><span style="font-weight: 400;">Meta-/Kommunikationsdaten/Nutzungsdaten (IP-Adresse, Betriebssystem, etc.).</span></li>
            //                                 <li><span style="font-weight: 400;">Sonstige, von Ihnen an uns &uuml;bermittelte personenbezogene Daten.</span></li>
            //                                 </ul>
            //                                 <p>&nbsp;</p>
            //                                 <h3>Betroffenenrechte nach DSGVO</h3>
            //                                 <p><span style="font-weight: 400;">Ihnen stehen laut den Bestimmungen der DSGVO grunds&auml;tzlich die folgende Rechte zu:</span></p>
            //                                 <ul>
            //                                 <li style="font-weight: 400;" aria-level="1"><span style="font-weight: 400;">Recht auf Berichtigung (Artikel 16 DSGVO)</span></li>
            //                                 <li style="font-weight: 400;" aria-level="1"><span style="font-weight: 400;">Recht auf L&ouml;schung (&bdquo;Recht auf Vergessenwerden&ldquo;) (Artikel 17 DSGVO)</span></li>
            //                                 <li style="font-weight: 400;" aria-level="1"><span style="font-weight: 400;">Recht auf Einschr&auml;nkung der Verarbeitung (Artikel 18 DSGVO)</span></li>
            //                                 <li style="font-weight: 400;" aria-level="1"><span style="font-weight: 400;">Recht auf Benachrichtigung &ndash; Mitteilungspflicht im Zusammenhang mit der Berichtigung oder L&ouml;schung personenbezogener Daten oder der Einschr&auml;nkung der Verarbeitung (Artikel 19 DSGVO)</span></li>
            //                                 <li style="font-weight: 400;" aria-level="1"><span style="font-weight: 400;">Recht auf Daten&uuml;bertragbarkeit (Artikel 20 DSGVO)</span></li>
            //                                 <li style="font-weight: 400;" aria-level="1"><span style="font-weight: 400;">Widerspruchsrecht (Artikel 21 DSGVO)</span></li>
            //                                 <li style="font-weight: 400;" aria-level="1"><span style="font-weight: 400;">Recht, nicht einer ausschlie&szlig;lich auf einer automatisierten Verarbeitung &mdash; einschlie&szlig;lich Profiling &mdash; beruhenden Entscheidung unterworfen zu werden (Artikel 22 DSGVO)</span></li>
            //                                 </ul>
            //                                 <p><span style="font-weight: 400;">Wenn Sie glauben, dass die Verarbeitung Ihrer Daten gegen das Datenschutzrecht verst&ouml;&szlig;t oder Ihre datenschutzrechtlichen Anspr&uuml;che sonst in einer Weise verletzt worden sind, k&ouml;nnen Sie sich an die</span><a href="https://www.bfdi.bund.de"> <span style="font-weight: 400;">Bundesbeauftragte f&uuml;r den Datenschutz und die Informationsfreiheit (BfDI)</span></a><span style="font-weight: 400;"> wenden.</span></p>
            //                                 <h2><strong>&nbsp;</strong></h2>
            //                                 <h3>Automatische Datenspeicherung</h3>
            //                                 <p><span style="font-weight: 400;">Wenn Sie heutzutage Webseiten besuchen, werden gewisse Informationen automatisch erstellt und gespeichert, so auch auf dieser Webseite.</span></p>
            //                                 <p><span style="font-weight: 400;">Wenn Sie unsere Webseite so wie jetzt gerade besuchen, speichert unser Webserver (Computer auf dem diese Webseite gespeichert ist) automatisch Daten wie</span></p>
            //                                 <ul>
            //                                 <li style="font-weight: 400;" aria-level="1"><span style="font-weight: 400;">die Adresse (URL) der aufgerufenen Webseite</span></li>
            //                                 <li style="font-weight: 400;" aria-level="1"><span style="font-weight: 400;">Browser und Browserversion</span></li>
            //                                 <li style="font-weight: 400;" aria-level="1"><span style="font-weight: 400;">das verwendete Betriebssystem</span></li>
            //                                 <li style="font-weight: 400;" aria-level="1"><span style="font-weight: 400;">die Adresse (URL) der zuvor besuchten Seite (Referrer URL)</span></li>
            //                                 <li style="font-weight: 400;" aria-level="1"><span style="font-weight: 400;">den Hostname und die IP-Adresse des Ger&auml;ts von welchem aus zugegriffen wird</span></li>
            //                                 <li style="font-weight: 400;" aria-level="1"><span style="font-weight: 400;">Datum und Uhrzeit</span></li>
            //                                 </ul>
            //                                 <p><span style="font-weight: 400;">in Dateien (Webserver-Logfiles).</span></p>
            //                                 <p><span style="font-weight: 400;">In der Regel werden Webserver-Logfiles zwei Wochen gespeichert und danach automatisch gel&ouml;scht. Wir geben diese Daten nicht weiter, k&ouml;nnen jedoch nicht ausschlie&szlig;en, dass diese Daten beim Vorliegen von rechtswidrigem Verhalten eingesehen werden.</span></p>
            //                                 <p><span style="font-weight: 400;">&nbsp;</span></p>
            //                                 <h2>Cookies</h2>
            //                                 <p><span style="font-weight: 400;">Unsere Website verwendet HTTP-Cookies um nutzerspezifische Daten zu speichern.</span></p>
            //                                 <p><span style="font-weight: 400;">Im Folgenden erkl&auml;ren wir, was Cookies sind und warum Sie genutzt werden, damit Sie die folgende Datenschutzerkl&auml;rung besser verstehen.</span></p>
            //                                 <h3>Was genau sind Cookies?</h3>
            //                                 <p><span style="font-weight: 400;">Immer wenn Sie durch das Internet surfen, verwenden Sie einen Browser. Bekannte Browser sind beispielsweise Chrome, Safari, Firefox, Internet Explorer und Microsoft Edge. Die meisten Webseiten speichern kleine Text-Dateien in Ihrem Browser. Diese Dateien nennt man Cookies.</span></p>
            //                                 <p><span style="font-weight: 400;">Eines ist nicht von der Hand zu weisen: Cookies sind echt n&uuml;tzliche Helferlein. Fast alle Webseiten verwenden Cookies. Genauer gesprochen sind es HTTP-Cookies, da es auch noch andere Cookies f&uuml;r andere Anwendungsbereiche gibt. HTTP-Cookies sind kleine Dateien, die von unserer Website auf Ihrem Computer gespeichert werden. Diese Cookie-Dateien werden automatisch im Cookie-Ordner, quasi dem &ldquo;Hirn&rdquo; Ihres Browsers, untergebracht. Ein Cookie besteht aus einem Namen und einem Wert. Bei der Definition eines Cookies m&uuml;ssen zus&auml;tzlich ein oder mehrere Attribute angegeben werden.</span></p>
            //                                 <p><span style="font-weight: 400;">Cookies speichern gewisse Nutzerdaten von Ihnen, wie beispielsweise Sprache oder pers&ouml;nliche Seiteneinstellungen. Wenn Sie unsere Seite wieder aufrufen, &uuml;bermittelt Ihr Browser die &bdquo;userbezogenen&ldquo; Informationen an unsere Seite zur&uuml;ck. Dank der Cookies wei&szlig; unsere Website, wer Sie sind und bietet Ihnen Ihre gewohnte Standardeinstellung. In einigen Browsern hat jedes Cookie eine eigene Datei, in anderen wie beispielsweise Firefox sind alle Cookies in einer einzigen Datei gespeichert.</span></p>
            //                                 <p><span style="font-weight: 400;">Es gibt sowohl Erstanbieter Cookies als auch Drittanbieter-Cookies. Erstanbieter-Cookies werden direkt von unserer Seite erstellt, Drittanbieter-Cookies werden von Partner-Webseiten (z.B. Google Analytics) erstellt. Jedes Cookie ist individuell zu bewerten, da jedes Cookie andere Daten speichert. Auch die Ablaufzeit eines Cookies variiert von ein paar Minuten bis hin zu ein paar Jahren. Cookies sind keine Software-Programme und enthalten keine Viren, Trojaner oder andere &bdquo;Sch&auml;dlinge&ldquo;. Cookies k&ouml;nnen auch nicht auf Informationen Ihres PCs zugreifen.</span></p>
            //                                 <p><span style="font-weight: 400;">So k&ouml;nnen zum Beispiel Cookie-Daten aussehen:</span></p>
            //                                 <ul>
            //                                 <li style="font-weight: 400;" aria-level="1"><span style="font-weight: 400;">&nbsp;</span><span style="font-weight: 400;">Name: _ga</span></li>
            //                                 <li style="font-weight: 400;" aria-level="1"><span style="font-weight: 400;">Ablaufzeit: 2 Jahre</span></li>
            //                                 <li style="font-weight: 400;" aria-level="1"><span style="font-weight: 400;">Verwendung: Unterscheidung der Webseitenbesucher</span></li>
            //                                 <li style="font-weight: 400;" aria-level="1"><span style="font-weight: 400;">Beispielhafter Wert: GA1.2.1326744211.152311253188</span></li>
            //                                 </ul>
            //                                 <p><span style="font-weight: 400;">Ein Browser sollte folgende Mindestgr&ouml;&szlig;en unterst&uuml;tzen:</span></p>
            //                                 <ul>
            //                                 <li style="font-weight: 400;" aria-level="1"><span style="font-weight: 400;">Ein Cookie soll mindestens 4096 Bytes enthalten k&ouml;nnen</span></li>
            //                                 <li style="font-weight: 400;" aria-level="1"><span style="font-weight: 400;">Pro Domain sollen mindestens 50 Cookies gespeichert werden k&ouml;nnen</span></li>
            //                                 <li style="font-weight: 400;" aria-level="1"><span style="font-weight: 400;">Insgesamt sollen mindestens 3000 Cookies gespeichert werden k&ouml;nnen</span></li>
            //                                 </ul>
            //                                 <h3>Welche Arten von Cookies gibt es?</h3>
            //                                 <p><span style="font-weight: 400;">Die Frage welche Cookies wir im Speziellen verwenden, h&auml;ngt von den verwendeten Diensten ab und wird in der folgenden Abschnitten der Datenschutzerkl&auml;rung gekl&auml;rt. An dieser Stelle m&ouml;chten wir kurz auf die verschiedenen Arten von HTTP-Cookies eingehen.</span></p>
            //                                 <p><span style="font-weight: 400;">Man kann 4 Arten von Cookies unterscheiden:</span></p>
            //                                 <h4>Unbedingt notwendige Cookies</h4>
            //                                 <p>Diese Cookies sind n&ouml;tig, um grundlegende Funktionen der Website sicherzustellen. Zum Beispiel braucht es diese Cookies, wenn ein User ein Produkt in den Warenkorb legt, dann auf anderen Seiten weitersurft und sp&auml;ter erst zur Kasse geht. Durch diese Cookies wird der Warenkorb nicht gel&ouml;scht, selbst wenn der User sein Browserfenster schlie&szlig;t.</p>
            //                                 <h4>Funktionelle Cookies</h4>
            //                                 <p><span style="font-weight: 400;">Diese Cookies sammeln Infos &uuml;ber das Userverhalten und ob der User etwaige Fehlermeldungen bekommt. Zudem werden mithilfe dieser Cookies auch die Ladezeit und das Verhalten der Website bei verschiedenen Browsern gemessen.</span></p>
            //                                 <h4>Zielorientierte Cookies</h4>
            //                                 <p><span style="font-weight: 400;">Diese Cookies sorgen f&uuml;r eine bessere Nutzerfreundlichkeit. Beispielsweise werden eingegebene Standorte, Schriftgr&ouml;&szlig;en oder Formulardaten gespeichert.</span></p>
            //                                 <h4>Werbe-Cookies</h4>
            //                                 <p><span style="font-weight: 400;">Diese Cookies werden auch Targeting-Cookies genannt. Sie dienen dazu dem User individuell angepasste Werbung zu liefern. Das kann sehr praktisch, aber auch sehr nervig sein.</span></p>
            //                                 <p><span style="font-weight: 400;">&Uuml;blicherweise werden Sie beim erstmaligen Besuch einer Webseite gefragt, welche dieser Cookiearten Sie zulassen m&ouml;chten. Und nat&uuml;rlich wird diese Entscheidung auch in einem Cookie gespeichert.</span></p>
            //                                 <p>Wie kann ich Cookies l&ouml;schen?</p>
            //                                 <p><span style="font-weight: 400;">Wie und ob Sie Cookies verwenden wollen, entscheiden Sie selbst. Unabh&auml;ngig von welchem Service oder welcher Website die Cookies stammen, haben Sie immer die M&ouml;glichkeit Cookies zu l&ouml;schen, nur teilweise zuzulassen oder zu deaktivieren. Zum Beispiel k&ouml;nnen Sie Cookies von Drittanbietern blockieren, aber alle anderen Cookies zulassen.</span></p>
            //                                 <p><span style="font-weight: 400;">Wenn Sie feststellen m&ouml;chten, welche Cookies in Ihrem Browser gespeichert wurden, wenn Sie Cookie-Einstellungen &auml;ndern oder l&ouml;schen wollen, k&ouml;nnen Sie dies in Ihren Browser-Einstellungen finden:</span></p>
            //                                 <p><a href="https://support.google.com/chrome/answer/95647?tid=311253188"><span style="font-weight: 400;">Chrome: Cookies in Chrome l&ouml;schen, aktivieren und verwalten</span></a></p>
            //                                 <p><a href="https://support.apple.com/de-at/guide/safari/sfri11471/mac?tid=311253188"><span style="font-weight: 400;">Safari: Verwalten von Cookies und Websitedaten mit Safari</span></a></p>
            //                                 <p><a href="https://support.mozilla.org/de/kb/cookies-und-website-daten-in-firefox-loschen?tid=311253188"><span style="font-weight: 400;">Firefox: Cookies l&ouml;schen, um Daten zu entfernen, die Websites auf Ihrem Computer abgelegt haben</span></a></p>
            //                                 <p><a href="https://support.microsoft.com/de-at/help/17442/windows-internet-explorer-delete-manage-cookies?tid=311253188"><span style="font-weight: 400;">Internet Explorer: L&ouml;schen und Verwalten von Cookies</span></a></p>
            //                                 <p><a href="https://support.microsoft.com/de-at/help/4027947/windows-delete-cookies?tid=311253188"><span style="font-weight: 400;">Microsoft Edge: L&ouml;schen und Verwalten von Cookies</span></a></p>
            //                                 <p><span style="font-weight: 400;">Falls Sie grunds&auml;tzlich keine Cookies haben wollen, k&ouml;nnen Sie Ihren Browser so einrichten, dass er Sie immer informiert, wenn ein Cookie gesetzt werden soll. So k&ouml;nnen Sie bei jedem einzelnen Cookie entscheiden, ob Sie das Cookie erlauben oder nicht. Die Vorgangsweise ist je nach Browser verschieden. Am besten ist es Sie suchen die Anleitung in Google mit dem Suchbegriff &ldquo;Cookies l&ouml;schen Chrome&rdquo; oder &ldquo;Cookies deaktivieren Chrome&rdquo; im Falle eines Chrome Browsers oder tauschen das Wort &ldquo;Chrome&rdquo; gegen den Namen Ihres Browsers, z.B. Edge, Firefox, Safari aus.</span></p>
            //                                 <h4>Wie sieht es mit meinem Datenschutz aus?</h4>
            //                                 <p><span style="font-weight: 400;">Seit 2009 gibt es die sogenannten &bdquo;Cookie-Richtlinien&ldquo;. Darin ist festgehalten, dass das Speichern von Cookies eine Einwilligung von Ihnen verlangt. Innerhalb der EU-L&auml;nder gibt es allerdings noch sehr unterschiedliche Reaktionen auf diese Richtlinien. In Deutschland wurden die Cookie-Richtlinien nicht als nationales Recht umgesetzt. Stattdessen erfolgte die Umsetzung dieser Richtlinie weitgehend in &sect; 15 Abs.3 des Telemediengesetzes (TMG).</span></p>
            //                                 <p><span style="font-weight: 400;">Wenn Sie mehr &uuml;ber Cookies wissen m&ouml;chten und technischen Dokumentationen nicht scheuen, empfehlen wir </span><a href="https://tools.ietf.org/html/rfc6265"><span style="font-weight: 400;">https://tools.ietf.org/html/rfc6265</span></a><span style="font-weight: 400;">, dem Request for Comments der Internet Engineering Task Force (IETF) namens &ldquo;HTTP State Management Mechanism&rdquo;.</span></p>
            //                                 <h4>Speicherung pers&ouml;nlicher Daten</h4>
            //                                 <p><span style="font-weight: 400;">Pers&ouml;nliche Daten, die Sie uns auf dieser Website elektronisch &uuml;bermitteln, wie zum Beispiel Name, E-Mail-Adresse, Adresse oder andere pers&ouml;nlichen Angaben im Rahmen der &Uuml;bermittlung eines Formulars oder Kommentaren im Blog, werden von uns gemeinsam mit dem Zeitpunkt und der IP-Adresse nur zum jeweils angegebenen Zweck verwendet, sicher verwahrt und nicht an Dritte weitergegeben.</span></p>
            //                                 <p><span style="font-weight: 400;">Wir nutzen Ihre pers&ouml;nlichen Daten somit nur f&uuml;r die Kommunikation mit jenen Besuchern, die Kontakt ausdr&uuml;cklich w&uuml;nschen und f&uuml;r die Abwicklung der auf dieser Webseite angebotenen Dienstleistungen und Produkte. Wir geben Ihre pers&ouml;nlichen Daten ohne Zustimmung nicht weiter, k&ouml;nnen jedoch nicht ausschlie&szlig;en, dass diese Daten beim Vorliegen von rechtswidrigem Verhalten eingesehen werden.</span></p>
            //                                 <p><span style="font-weight: 400;">Wenn Sie uns pers&ouml;nliche Daten per E-Mail schicken &ndash; somit abseits dieser Webseite &ndash; k&ouml;nnen wir keine sichere &Uuml;bertragung und den Schutz Ihrer Daten garantieren. Wir empfehlen Ihnen, vertrauliche Daten niemals unverschl&uuml;sselt per E-Mail zu &uuml;bermitteln.</span></p>
            //                                 <p><span style="font-weight: 400;">Die Rechtsgrundlage besteht nach</span><a href="https://eur-lex.europa.eu/legal-content/DE/TXT/HTML/?uri=CELEX:32016R0679&amp;from=DE&amp;tid=311253188"> <span style="font-weight: 400;">Artikel 6&nbsp; Absatz 1 a DSGVO</span></a><span style="font-weight: 400;"> (Rechtm&auml;&szlig;igkeit der Verarbeitung) darin, dass Sie uns die Einwilligung zur Verarbeitung der von Ihnen eingegebenen Daten geben. Sie k&ouml;nnen diesen Einwilligung jederzeit widerrufen &ndash; eine formlose E-Mail reicht aus, Sie finden unsere Kontaktdaten im Impressum.</span></p>
            //                                 <h4>Auswertung des Besucherverhaltens</h4>
            //                                 <p><span style="font-weight: 400;">In der folgenden Datenschutzerkl&auml;rung informieren wir Sie dar&uuml;ber, ob und wie wir Daten Ihres Besuchs dieser Website auswerten. Die Auswertung der gesammelten Daten erfolgt in der Regel anonym und wir k&ouml;nnen von Ihrem Verhalten auf dieser Website nicht auf Ihre Person schlie&szlig;en.</span></p>
            //                                 <p><span style="font-weight: 400;">Mehr &uuml;ber M&ouml;glichkeiten dieser Auswertung der Besuchsdaten zu widersprechen erfahren Sie in der folgenden Datenschutzerkl&auml;rung.</span></p>
            //                                 <h3>TLS-Verschl&uuml;sselung mit https</h3>
            //                                 <p><span style="font-weight: 400;">Wir verwenden https um Daten abh&ouml;rsicher im Internet zu &uuml;bertragen (Datenschutz durch Technikgestaltung</span><a href="https://eur-lex.europa.eu/legal-content/DE/TXT/HTML/?uri=CELEX:32016R0679&amp;from=DE&amp;tid=311253188"> <span style="font-weight: 400;">Artikel 25 Absatz 1 DSGVO</span></a><span style="font-weight: 400;">). Durch den Einsatz von TLS (Transport Layer Security), einem Verschl&uuml;sselungsprotokoll zur sicheren Daten&uuml;bertragung im Internet k&ouml;nnen wir den Schutz vertraulicher Daten sicherstellen. Sie erkennen die Benutzung dieser Absicherung der Daten&uuml;bertragung am kleinen Schlo&szlig;symbol links oben im Browser und der Verwendung des Schemas https (anstatt http) als Teil unserer Internetadresse.</span></p>
            //                                 <p><span style="font-weight: 400;">&nbsp;</span></p>
            //                                 <h3>Google Analytics Datenschutzerkl&auml;rung</h3>
            //                                 <p><span style="font-weight: 400;">Wir verwenden auf unserer Website das Analyse-Tracking Tool Google Analytics (GA) des amerikanischen Unternehmens Google Inc. F&uuml;r den europ&auml;ischen Raum ist das Unternehmen Google Ireland Limited (Gordon House, Barrow Street Dublin 4, Irland) f&uuml;r alle Google-Dienste verantwortlich. Google Analytics sammelt Daten &uuml;ber Ihre Handlungen auf unserer Website. Wenn Sie beispielsweise einen Link anklicken, wird diese Aktion in einem Cookie gespeichert und an Google Analytics versandt. Mithilfe der Berichte, die wir von Google Analytics erhalten, k&ouml;nnen wir unsere Website und unser Service besser an Ihre W&uuml;nsche anpassen. Im Folgenden gehen wir n&auml;her auf das Tracking Tool ein und informieren Sie vor allem dar&uuml;ber, welche Daten gespeichert werden und wie Sie das verhindern k&ouml;nnen.</span></p>
            //                                 <h4>Was ist Google Analytics?</h4>
            //                                 <p><span style="font-weight: 400;">Google Analytics ist ein Trackingtool, das der Datenverkehrsanalyse unserer Website dient. Damit Google Analytics funktioniert, wird ein Tracking-Code in den Code unserer Website eingebaut. Wenn Sie unsere Website besuchen, zeichnet dieser Code verschiedene Handlungen auf, die Sie auf unserer Website ausf&uuml;hren. Sobald Sie unsere Website verlassen, werden diese Daten an die Google-Analytics-Server gesendet und dort gespeichert.</span></p>
            //                                 <p><span style="font-weight: 400;">Google verarbeitet die Daten und wir bekommen Berichte &uuml;ber Ihr Userverhalten. Dabei kann es sich unter anderem um folgende Berichte handeln:</span></p>
            //                                 <ul>
            //                                 <li style="font-weight: 400;" aria-level="1"><span style="font-weight: 400;">Zielgruppenberichte: &Uuml;ber Zielgruppenberichte lernen wir unsere User besser kennen und wissen genauer, wer sich f&uuml;r unser Service interessiert.</span></li>
            //                                 <li style="font-weight: 400;" aria-level="1"><span style="font-weight: 400;">Anzeigeberichte: Durch Anzeigeberichte k&ouml;nnen wir unsere Onlinewerbung leichter analysieren und verbessern.</span></li>
            //                                 <li style="font-weight: 400;" aria-level="1"><span style="font-weight: 400;">Akquisitionsberichte: Akquisitionsberichte geben uns hilfreiche Informationen dar&uuml;ber, wie wir mehr Menschen f&uuml;r unser Service begeistern k&ouml;nnen.</span></li>
            //                                 <li style="font-weight: 400;" aria-level="1"><span style="font-weight: 400;">Verhaltensberichte: Hier erfahren wir, wie Sie mit unserer Website interagieren. Wir k&ouml;nnen nachvollziehen welchen Weg Sie auf unserer Seite zur&uuml;cklegen und welche Links Sie anklicken.</span></li>
            //                                 <li style="font-weight: 400;" aria-level="1"><span style="font-weight: 400;">Conversionsberichte: Conversion nennt man einen Vorgang, bei dem Sie aufgrund einer Marketing-Botschaft eine gew&uuml;nschte Handlung ausf&uuml;hren. Zum Beispiel, wenn Sie von einem reinen Websitebesucher zu einem K&auml;ufer oder Newsletter-Abonnent werden. Mithilfe dieser Berichte erfahren wir mehr dar&uuml;ber, wie unsere Marketing-Ma&szlig;nahmen bei Ihnen ankommen. So wollen wir unsere Conversionrate steigern.</span></li>
            //                                 <li style="font-weight: 400;" aria-level="1"><span style="font-weight: 400;">Echtzeitberichte: Hier erfahren wir immer sofort, was gerade auf unserer Website passiert. Zum Beispiel sehen wir wie viele User gerade diesen Text lesen.</span></li>
            //                                 </ul>
            //                                 <h4>Warum verwenden wir Google Analytics auf unserer Webseite?</h4>
            //                                 <p><span style="font-weight: 400;">Unser Ziel mit dieser Website ist klar: Wir wollen Ihnen das bestm&ouml;gliche Service bieten. Die Statistiken und Daten von Google Analytics helfen uns dieses Ziel zu erreichen.</span></p>
            //                                 <p><span style="font-weight: 400;">Die statistisch ausgewerteten Daten zeigen uns ein klares Bild von den St&auml;rken und Schw&auml;chen unserer Website. Einerseits k&ouml;nnen wir unsere Seite so optimieren, dass sie von interessierten Menschen auf Google leichter gefunden wird. Andererseits helfen uns die Daten, Sie als Besucher besser zu verstehen. Wir wissen somit sehr genau, was wir an unserer Website verbessern m&uuml;ssen, um Ihnen das bestm&ouml;gliche Service zu bieten. Die Daten dienen uns auch, unsere Werbe- und Marketing-Ma&szlig;nahmen individueller und kosteng&uuml;nstiger durchzuf&uuml;hren. Schlie&szlig;lich macht es nur Sinn, unsere Produkte und Dienstleistungen Menschen zu zeigen, die sich daf&uuml;r interessieren.</span></p>
            //                                 <h4>Welche Daten werden von Google Analytics gespeichert?</h4>
            //                                 <p><span style="font-weight: 400;">Google Analytics erstellt mithilfe eines Tracking-Codes eine zuf&auml;llige, eindeutige ID, die mit Ihrem Browser-Cookie verbunden ist. So erkennt Sie Google Analytics als neuen User. Wenn Sie das n&auml;chste Mal unsere Seite besuchen, werden Sie als &bdquo;wiederkehrender&ldquo; User erkannt. Alle gesammelten Daten werden gemeinsam mit dieser User-ID gespeichert. So ist es &uuml;berhaupt erst m&ouml;glich pseudonyme Userprofile auszuwerten.</span></p>
            //                                 <p><span style="font-weight: 400;">Durch Kennzeichnungen wie Cookies und App-Instanz-IDs werden Ihre Interaktionen auf unserer Website gemessen. Interaktionen sind alle Arten von Handlungen, die Sie auf unserer Website ausf&uuml;hren. Wenn Sie auch andere Google-Systeme (wie z.B. ein Google-Konto) n&uuml;tzen, k&ouml;nnen &uuml;ber Google Analytics generierte Daten mit Drittanbieter-Cookies verkn&uuml;pft werden. Google gibt keine Google Analytics-Daten weiter, au&szlig;er wir als Websitebetreiber genehmigen das. Zu Ausnahmen kann es kommen, wenn es gesetzlich erforderlich ist.</span></p>
            //                                 <p><span style="font-weight: 400;">Folgende Cookies werden von Google Analytics verwendet:</span></p>
            //                                 <p><strong>Name:</strong><span style="font-weight: 400;"> _ga</span></p>
            //                                 <p><strong>Wert: </strong><span style="font-weight: 400;">2.1326744211.152311253188-5</span></p>
            //                                 <p><strong>Verwendungszweck:</strong><span style="font-weight: 400;"> Standardm&auml;&szlig;ig verwendet analytics.js das Cookie _ga, um die User-ID zu speichern. Grunds&auml;tzlich dient es zur Unterscheidung der Webseitenbesucher.</span></p>
            //                                 <p><strong>Ablaufdatum:</strong><span style="font-weight: 400;"> nach 2 Jahren</span></p>
            //                                 <p><strong>Name:</strong><span style="font-weight: 400;"> _gid</span></p>
            //                                 <p><strong>Wert: </strong><span style="font-weight: 400;">2.1687193234.152311253188-1</span></p>
            //                                 <p><strong>Verwendungszweck:</strong><span style="font-weight: 400;"> Das Cookie dient auch zur Unterscheidung der Webseitenbesucher.</span></p>
            //                                 <p><strong>Ablaufdatum:</strong><span style="font-weight: 400;"> nach 24 Stunden</span></p>
            //                                 <p><strong>Name:</strong><span style="font-weight: 400;"> _gat_gtag_UA_&lt;property-id&gt;</span></p>
            //                                 <p><strong>Wert:</strong><span style="font-weight: 400;"> 1</span></p>
            //                                 <p><strong>Verwendungszweck:</strong><span style="font-weight: 400;"> Wird zum Senken der Anforderungsrate verwendet. Wenn Google Analytics &uuml;ber den Google Tag Manager bereitgestellt wird, erh&auml;lt dieser Cookie den Namen _dc_gtm_ &lt;property-id&gt;.</span></p>
            //                                 <p><strong>Ablaufdatum: </strong><span style="font-weight: 400;">nach 1 Minute</span></p>
            //                                 <p><strong>Name:</strong><span style="font-weight: 400;"> AMP_TOKEN</span></p>
            //                                 <p><strong>Wert:</strong><span style="font-weight: 400;"> keine Angaben</span></p>
            //                                 <p><strong>Verwendungszweck:</strong><span style="font-weight: 400;"> Das Cookie hat einen Token, mit dem eine User ID vom AMP-Client-ID-Dienst abgerufen werden kann. Andere m&ouml;gliche Werte weisen auf eine Abmeldung, eine Anfrage oder einen Fehler hin.</span></p>
            //                                 <p><strong>Ablaufdatum:</strong><span style="font-weight: 400;"> nach 30 Sekunden bis zu einem Jahr</span></p>
            //                                 <p><strong>Name:</strong><span style="font-weight: 400;"> __utma</span></p>
            //                                 <p><strong>Wert: </strong><span style="font-weight: 400;">1564498958.1564498958.1564498958.1</span></p>
            //                                 <p><strong>Verwendungszweck:</strong><span style="font-weight: 400;"> Mit diesem Cookie kann man Ihr Verhalten auf der Website verfolgen und die Leistung messen. Das Cookie wird jedes Mal aktualisiert, wenn Informationen an Google Analytics gesendet werden.</span></p>
            //                                 <p><strong>Ablaufdatum:</strong><span style="font-weight: 400;"> nach 2 Jahren</span></p>
            //                                 <p><strong>Name:</strong><span style="font-weight: 400;"> __utmt</span></p>
            //                                 <p><strong>Wert:</strong><span style="font-weight: 400;"> 1</span></p>
            //                                 <p><strong>Verwendungszweck:</strong><span style="font-weight: 400;"> Das Cookie wird wie _gat_gtag_UA_&lt;property-id&gt; zum Drosseln der Anforderungsrate verwendet.</span></p>
            //                                 <p><strong>Ablaufdatum:</strong><span style="font-weight: 400;"> nach 10 Minuten</span></p>
            //                                 <p><strong>Name:</strong><span style="font-weight: 400;"> __utmb</span></p>
            //                                 <p><strong>Wert: </strong><span style="font-weight: 400;">3.10.1564498958</span></p>
            //                                 <p><strong>Verwendungszweck:</strong><span style="font-weight: 400;"> Dieses Cookie wird verwendet, um neue Sitzungen zu bestimmen. Es wird jedes Mal aktualisiert, wenn neue Daten bzw. Infos an Google Analytics gesendet werden.</span></p>
            //                                 <p><strong>Ablaufdatum:</strong><span style="font-weight: 400;"> nach 30 Minuten</span></p>
            //                                 <p><strong>Name:</strong><span style="font-weight: 400;"> __utmc</span></p>
            //                                 <p><strong>Wert:</strong><span style="font-weight: 400;"> 167421564</span></p>
            //                                 <p><strong>Verwendungszweck:</strong><span style="font-weight: 400;"> Dieses Cookie wird verwendet, um neue Sitzungen f&uuml;r wiederkehrende Besucher festzulegen. Dabei handelt es sich um ein Session-Cookie, und es wird nur solange gespeichert, bis Sie den Browser wieder schlie&szlig;en.</span></p>
            //                                 <p><strong>Ablaufdatum:</strong><span style="font-weight: 400;"> Nach Schlie&szlig;ung des Browsers</span></p>
            //                                 <p><strong>Name:</strong><span style="font-weight: 400;"> __utmz</span></p>
            //                                 <p><strong>Wert:</strong><span style="font-weight: 400;"> m|utmccn=(referral)|utmcmd=referral|utmcct=/</span></p>
            //                                 <p><strong>Verwendungszweck:</strong><span style="font-weight: 400;"> Das Cookie wird verwendet, um die Quelle des Besucheraufkommens auf unserer Website zu identifizieren. Das hei&szlig;t, das Cookie speichert, von wo Sie auf unsere Website gekommen sind. Das kann eine andere Seite bzw. eine Werbeschaltung gewesen sein.</span></p>
            //                                 <p><strong>Ablaufdatum:</strong><span style="font-weight: 400;"> nach 6 Monaten</span></p>
            //                                 <p><strong>Name:</strong><span style="font-weight: 400;"> __utmv</span></p>
            //                                 <p><strong>Wert:</strong><span style="font-weight: 400;"> keine Angabe</span></p>
            //                                 <p><strong>Verwendungszweck:</strong><span style="font-weight: 400;"> Das Cookie wird verwendet, um benutzerdefinierte Userdaten zu speichern. Es wird immer aktualisiert, wenn Informationen an Google Analytics gesendet werden.</span></p>
            //                                 <p><strong>Ablaufdatum:</strong><span style="font-weight: 400;"> nach 2 Jahren</span></p>
            //                                 <p><strong>Anmerkung:</strong><span style="font-weight: 400;"> Diese Aufz&auml;hlung kann keinen Anspruch auf Vollst&auml;ndigkeit erheben, da Google die Wahl seiner Cookies immer wieder ver&auml;ndert.</span></p>
            //                                 <p><span style="font-weight: 400;">Hier zeigen wir Ihnen einen &Uuml;berblick &uuml;ber die wichtigsten Daten, die mit Google Analytics erhoben werden:</span></p>
            //                                 <p><strong>Heatmaps:</strong><span style="font-weight: 400;"> Google legt sogenannte Heatmaps an. &Uuml;ber Heatmaps sieht man genau jene Bereiche, die Sie anklicken. So bekommen wir Informationen, wo Sie auf unserer Seite &bdquo;unterwegs&ldquo; sind.</span></p>
            //                                 <p><strong>Sitzungsdauer:</strong><span style="font-weight: 400;"> Als Sitzungsdauer bezeichnet Google die Zeit, die Sie auf unserer Seite verbringen, ohne die Seite zu verlassen. Wenn Sie 20 Minuten inaktiv waren, endet die Sitzung automatisch.</span></p>
            //                                 <p><strong>Absprungrate</strong><span style="font-weight: 400;"> (engl. Bouncerate): Von einem Absprung ist die Rede, wenn Sie auf unserer Website nur eine Seite ansehen und dann unsere Website wieder verlassen.</span></p>
            //                                 <p><strong>Kontoerstellung:</strong><span style="font-weight: 400;"> Wenn Sie auf unserer Website ein Konto erstellen bzw. eine Bestellung machen, erhebt Google Analytics diese Daten.</span></p>
            //                                 <p><strong>IP-Adresse:</strong><span style="font-weight: 400;"> Die IP-Adresse wird nur in gek&uuml;rzter Form dargestellt, damit keine eindeutige Zuordnung m&ouml;glich ist.</span></p>
            //                                 <p><strong>Standort:</strong><span style="font-weight: 400;"> &Uuml;ber die IP-Adresse kann das Land und Ihr ungef&auml;hrer Standort bestimmt werden. Diesen Vorgang bezeichnet man auch als IP- Standortbestimmung.</span></p>
            //                                 <p><strong>Technische Informationen:</strong><span style="font-weight: 400;"> Zu den technischen Informationen z&auml;hlen unter anderem Ihr Browsertyp, Ihr Internetanbieter oder Ihre Bildschirmaufl&ouml;sung.</span></p>
            //                                 <p><strong>Herkunftsquelle:</strong><span style="font-weight: 400;"> Google Analytics beziehungsweise uns, interessiert nat&uuml;rlich auch &uuml;ber welche Website oder welche Werbung Sie auf unsere Seite gekommen sind.</span></p>
            //                                 <p><span style="font-weight: 400;">Weitere Daten sind Kontaktdaten, etwaige Bewertungen, das Abspielen von Medien (z.B., wenn Sie ein Video &uuml;ber unsere Seite abspielen), das Teilen von Inhalten &uuml;ber Social Media oder das Hinzuf&uuml;gen zu Ihren Favoriten. Die Aufz&auml;hlung hat keinen Vollst&auml;ndigkeitsanspruch und dient nur zu einer allgemeinen Orientierung der Datenspeicherung durch Google Analytics.</span></p>
            //                                 <h4><strong>Wie lange und wo werden die Daten gespeichert?</strong></h4>
            //                                 <p><span style="font-weight: 400;">Google hat Ihre Server auf der ganzen Welt verteilt. Die meisten Server befinden sich in Amerika und folglich werden Ihre Daten meist auf amerikanischen Servern gespeichert. Hier k&ouml;nnen Sie genau nachlesen wo sich die Google-Rechenzentren befinden:</span><a href="https://www.google.com/about/datacenters/inside/locations/?hl=de"> <span style="font-weight: 400;">https://www.google.com/about/datacenters/inside/locations/?hl=de</span></a></p>
            //                                 <p><span style="font-weight: 400;">Ihre Daten werden auf verschiedenen physischen Datentr&auml;gern verteilt. Das hat den Vorteil, dass die Daten schneller abrufbar sind und vor Manipulation besser gesch&uuml;tzt sind. In jedem Google-Rechenzentrum gibt es entsprechende Notfallprogramme f&uuml;r Ihre Daten. Wenn beispielsweise die Hardware bei Google ausf&auml;llt oder Naturkatastrophen Server lahmlegen, bleibt das Risiko einer Dienstunterbrechung bei Google dennoch gering.</span></p>
            //                                 <p><span style="font-weight: 400;">Standardisiert ist bei Google Analytics eine Aufbewahrungsdauer Ihrer Userdaten von 26 Monaten eingestellt. Dann werden Ihre Userdaten gel&ouml;scht. Allerdings haben wir die M&ouml;glichkeit, die Aufbewahrungsdauer von Nutzdaten selbst zu w&auml;hlen. Daf&uuml;r stehen uns f&uuml;nf Varianten zur Verf&uuml;gung:</span></p>
            //                                 <ul>
            //                                 <li style="font-weight: 400;" aria-level="1"><span style="font-weight: 400;">L&ouml;schung nach 14 Monaten</span></li>
            //                                 <li style="font-weight: 400;" aria-level="1"><span style="font-weight: 400;">L&ouml;schung nach 26 Monaten</span></li>
            //                                 <li style="font-weight: 400;" aria-level="1"><span style="font-weight: 400;">L&ouml;schung nach 38 Monaten</span></li>
            //                                 <li style="font-weight: 400;" aria-level="1"><span style="font-weight: 400;">L&ouml;schung nach 50 Monaten</span></li>
            //                                 <li style="font-weight: 400;" aria-level="1"><span style="font-weight: 400;">Keine automatische L&ouml;schung</span></li>
            //                                 </ul>
            //                                 <p><span style="font-weight: 400;">Wenn der festgelegte Zeitraum abgelaufen ist, werden einmal im Monat die Daten gel&ouml;scht. Diese Aufbewahrungsdauer gilt f&uuml;r Ihre Daten, die mit Cookies, Usererkennung und Werbe-IDs (z.B. Cookies der DoubleClick-Domain) verkn&uuml;pft sind. Berichtergebnisse basieren auf aggregierten Daten und werden unabh&auml;ngig von Nutzerdaten gespeichert. Aggregierte Daten sind eine Zusammenschmelzung von Einzeldaten zu einer gr&ouml;&szlig;eren Einheit.</span></p>
            //                                 <h4>Wie kann ich meine Daten l&ouml;schen bzw. die Datenspeicherung verhindern?</h4>
            //                                 <p><span style="font-weight: 400;">Nach dem Datenschutzrecht der Europ&auml;ischen Union haben Sie das Recht, Auskunft &uuml;ber Ihre Daten zu erhalten, sie zu aktualisieren, zu l&ouml;schen oder einzuschr&auml;nken. Mithilfe des Browser-Add-ons zur Deaktivierung von Google Analytics-JavaScript (ga.js, analytics.js, dc.js) verhindern Sie, dass Google Analytics Ihre Daten verwendet. Das Browser-Add-on k&ouml;nnen Sie unter</span><a href="https://tools.google.com/dlpage/gaoptout?hl=de"> <span style="font-weight: 400;">https://tools.google.com/dlpage/gaoptout?hl=de</span></a><span style="font-weight: 400;"> runterladen und installieren. Beachten Sie bitte, dass durch dieses Add-on nur die Datenerhebung durch Google Analytics deaktiviert wird.</span></p>
            //                                 <p><span style="font-weight: 400;">Falls Sie grunds&auml;tzlich Cookies (unabh&auml;ngig von Google Analytics) deaktivieren, l&ouml;schen oder verwalten wollen, gibt es f&uuml;r jeden Browser eine eigene Anleitung:</span></p>
            //                                 <p><a href="https://support.google.com/chrome/answer/95647?tid=311253188"><span style="font-weight: 400;">Chrome: Cookies in Chrome l&ouml;schen, aktivieren und verwalten</span></a></p>
            //                                 <p><a href="https://support.apple.com/de-at/guide/safari/sfri11471/mac?tid=311253188"><span style="font-weight: 400;">Safari: Verwalten von Cookies und Websitedaten mit Safari</span></a></p>
            //                                 <p><a href="https://support.mozilla.org/de/kb/cookies-und-website-daten-in-firefox-loschen?tid=311253188"><span style="font-weight: 400;">Firefox: Cookies l&ouml;schen, um Daten zu entfernen, die Websites auf Ihrem Computer abgelegt haben</span></a></p>
            //                                 <p><a href="https://support.microsoft.com/de-at/help/17442/windows-internet-explorer-delete-manage-cookies?tid=311253188"><span style="font-weight: 400;">Internet Explorer: L&ouml;schen und Verwalten von Cookies</span></a></p>
            //                                 <p><a href="https://support.microsoft.com/de-at/help/4027947/windows-delete-cookies?tid=311253188"><span style="font-weight: 400;">Microsoft Edge: L&ouml;schen und Verwalten von Cookies</span></a></p>
            //                                 <p><span style="font-weight: 400;">Google Analytics ist aktiver Teilnehmer beim EU-U.S. Privacy Shield Framework, wodurch der korrekte und sichere Datentransfer pers&ouml;nlicher Daten geregelt wird. Mehr Informationen dazu finden Sie auf</span><a href="https://www.privacyshield.gov/participant?id=a2zt000000001L5AAI"> <span style="font-weight: 400;">https://www.privacyshield.gov/participant?id=a2zt000000001L5AAI&amp;tid=311253188</span></a><span style="font-weight: 400;">. Wir hoffen wir konnten Ihnen die wichtigsten Informationen rund um die Datenverarbeitung von Google Analytics n&auml;herbringen. Wenn Sie mehr &uuml;ber den Tracking-Dienst erfahren wollen, empfehlen wir diese beiden Links:</span><a href="http://www.google.com/analytics/terms/de.html"> <span style="font-weight: 400;">http://www.google.com/analytics/terms/de.html</span></a><span style="font-weight: 400;"> und</span><a href="https://support.google.com/analytics/answer/6004245?hl=de"> <span style="font-weight: 400;">https://support.google.com/analytics/answer/6004245?hl=de</span></a><span style="font-weight: 400;">.</span></p>
            //                                 <h2>Google Analytics IP-Anonymisierung</h2>
            //                                 <p><span style="font-weight: 400;">Wir haben auf dieser Webseite die IP-Adressen-Anonymisierung von Google Analytics implementiert. Diese Funktion wurde von Google entwickelt, damit diese Webseite die geltenden Datenschutzbestimmungen und Empfehlungen der lokalen Datenschutzbeh&ouml;rden einhalten kann, wenn diese eine Speicherung der vollst&auml;ndigen IP-Adresse untersagen. Die Anonymisierung bzw. Maskierung der IP findet statt, sobald die IP-Adressen im Google Analytics-Datenerfassungsnetzwerk eintreffen und bevor eine Speicherung oder Verarbeitung der Daten stattfindet.</span></p>
            //                                 <p><span style="font-weight: 400;">Mehr Informationen zur IP-Anonymisierung finden Sie auf </span><a href="https://support.google.com/analytics/answer/2763052?hl=de"><span style="font-weight: 400;">https://support.google.com/analytics/answer/2763052?hl=de</span></a><span style="font-weight: 400;">.</span></p>
            //                                 <h2>Google Analytics Berichte zu demografischen Merkmalen und Interessen</h2>
            //                                 <p><span style="font-weight: 400;">Wir haben in Google Analytics die Funktionen f&uuml;r Werbeberichte eingeschaltet. Die Berichte zu demografischen Merkmalen und Interessen enthalten Angaben zu Alter, Geschlecht und Interessen. Damit k&ouml;nnen wir uns &ndash; ohne diese Daten einzelnen Personen zuordnen zu k&ouml;nnen &ndash; ein besseres Bild von unseren Nutzern machen. Mehr &uuml;ber die Werbefunktionen erfahren Sie</span><a href="https://support.google.com/analytics/answer/3450482?hl=de_AT&amp;utm_id=ad"> <span style="font-weight: 400;">auf https://support.google.com/analytics/answer/3450482?hl=de_AT&amp;utm_id=ad</span></a><span style="font-weight: 400;">.</span></p>
            //                                 <p><span style="font-weight: 400;">Sie k&ouml;nnen die Nutzung der Aktivit&auml;ten und Informationen Ihres Google Kontos unter &ldquo;Einstellungen f&uuml;r Werbung&rdquo; auf</span><a href="https://adssettings.google.com/authenticated"> <span style="font-weight: 400;">https://adssettings.google.com/authenticated</span></a><span style="font-weight: 400;"> per Checkbox beenden.</span></p>
            //                                 <h2>Google Analytics Zusatz zur Datenverarbeitung</h2>
            //                                 <p><span style="font-weight: 400;">Wir haben mit Google einen Direktkundenvertrag zur Verwendung von Google Analytics abgeschlossen, indem wir den &ldquo;Zusatz zur Datenverarbeitung&rdquo; in Google Analytics akzeptiert haben.</span></p>
            //                                 <p><span style="font-weight: 400;">Mehr &uuml;ber den Zusatz zur Datenverarbeitung f&uuml;r Google Analytics finden Sie hier:</span><a href="https://support.google.com/analytics/answer/3379636?hl=de&amp;utm_id=ad"> <span style="font-weight: 400;">https://support.google.com/analytics/answer/3379636?hl=de&amp;utm_id=ad</span></a></p>
            //                                 <h2>Facebook-Pixel Datenschutzerkl&auml;rung</h2>
            //                                 <p><span style="font-weight: 400;">Wir verwenden auf unserer Webseite das Facebook-Pixel von Facebook. Daf&uuml;r haben wir einen Code auf unserer Webseite implementiert. Der Facebook-Pixel ist ein Ausschnitt aus JavaScript-Code, der eine Ansammlung von Funktionen l&auml;dt, mit denen Facebook Ihre Userhandlungen verfolgen kann, sofern Sie &uuml;ber Facebook-Ads auf unsere Webseite gekommen sind. Wenn Sie beispielsweise ein Produkt auf unserer Webseite erwerben, wird das Facebook-Pixel ausgel&ouml;st und speichert Ihre Handlungen auf unserer Webseite in einem oder mehreren Cookies. Diese Cookies erm&ouml;glichen es Facebook Ihre Userdaten (Kundendaten wie IP-Adresse, User-ID) mit den Daten Ihres Facebook-Kontos abzugleichen. Dann l&ouml;scht Facebook diese Daten wieder. Die erhobenen Daten sind f&uuml;r uns anonym und nicht einsehbar und werden nur im Rahmen von Werbeanzeigenschaltungen nutzbar. Wenn Sie selbst Facebook-User sind und angemeldet sind, wird der Besuch unserer Webseite automatisch Ihrem Facebook-Benutzerkonto zugeordnet.</span></p>
            //                                 <p><span style="font-weight: 400;">Wir wollen unsere Dienstleistungen bzw. Produkte nur jenen Menschen zeigen, die sich auch wirklich daf&uuml;r interessieren. Mithilfe von Facebook-Pixel k&ouml;nnen unsere Werbema&szlig;nahmen besser auf Ihre W&uuml;nsche und Interessen abgestimmt werden. So bekommen Facebook-User (sofern sie personalisierte Werbung erlaubt haben) passende Werbung zu sehen. Weiters verwendet Facebook die erhobenen Daten zu Analysezwecken und eigenen Werbeanzeigen.</span></p>
            //                                 <p><span style="font-weight: 400;">Im Folgenden zeigen wir Ihnen jene Cookies, die durch das Einbinden von Facebook-Pixel auf einer Testseite gesetzt wurden. Bitte beachten Sie, dass dies nur Beispiel-Cookies sind. Je nach Interaktion auf unserer Webseite werden unterschiedliche Cookies gesetzt.</span></p>
            //                                 <p><strong>Name:</strong><span style="font-weight: 400;"> _fbp</span></p>
            //                                 <p><strong>Wert:</strong><span style="font-weight: 400;"> fb.1.1568287647279.257405483-6311253188-7</span></p>
            //                                 <p><strong>Verwendungszweck:</strong><span style="font-weight: 400;"> Dieses Cookie verwendet Facebook, um Werbeprodukte anzuzeigen.</span></p>
            //                                 <p><strong>Ablaufdatum:</strong><span style="font-weight: 400;"> nach 3 Monaten</span></p>
            //                                 <p><strong>Name:</strong><span style="font-weight: 400;"> fr</span></p>
            //                                 <p><strong>Wert:</strong><span style="font-weight: 400;"> 0aPf312HOS5Pboo2r..Bdeiuf&hellip;1.0.Bdeiuf.</span></p>
            //                                 <p><strong>Verwendungszweck:</strong><span style="font-weight: 400;"> Dieses Cookie wird verwendet, damit Facebook-Pixel auch ordentlich funktioniert.</span></p>
            //                                 <p><strong>Ablaufdatum:</strong><span style="font-weight: 400;"> nach 3 Monaten</span></p>
            //                                 <p><strong>Name:</strong><span style="font-weight: 400;"> comment_author_50ae8267e2bdf1253ec1a5769f48e062311253188-3</span></p>
            //                                 <p><strong>Wert:</strong><span style="font-weight: 400;"> Name des Autors</span></p>
            //                                 <p><strong>Verwendungszweck:</strong><span style="font-weight: 400;"> Dieses Cookie speichert den Text und den Namen eines Users, der beispielsweise einen Kommentar hinterl&auml;sst.</span></p>
            //                                 <p><strong>Ablaufdatum:</strong><span style="font-weight: 400;"> nach 12 Monaten</span></p>
            //                                 <p><strong>Name:</strong><span style="font-weight: 400;"> comment_author_url_50ae8267e2bdf1253ec1a5769f48e062</span></p>
            //                                 <p><strong>Wert:</strong><span style="font-weight: 400;"> https%3A%2F%2Fwww.testseite&hellip;%2F (URL des Autors)</span></p>
            //                                 <p><strong>Verwendungszweck:</strong><span style="font-weight: 400;"> Dieses Cookie speichert die URL der Website, die der User in einem Textfeld auf unserer Webseite eingibt.</span></p>
            //                                 <p><strong>Ablaufdatum:</strong><span style="font-weight: 400;"> nach 12 Monaten</span></p>
            //                                 <p><strong>Name:</strong><span style="font-weight: 400;"> comment_author_email_50ae8267e2bdf1253ec1a5769f48e062</span></p>
            //                                 <p><strong>Wert:</strong><span style="font-weight: 400;"> E-Mail-Adresse des Autors</span></p>
            //                                 <p><strong>Verwendungszweck:</strong><span style="font-weight: 400;"> Dieses Cookie speichert die E-Mail-Adresse des Users, sofern er sie auf der Website bekannt gegeben hat.</span></p>
            //                                 <p><strong>Ablaufdatum:</strong><span style="font-weight: 400;"> nach 12 Monaten</span></p>
            //                                 <p><strong>Anmerkung: </strong><span style="font-weight: 400;">Die oben genannten Cookies beziehen sich auf ein individuelles Userverhalten. Speziell bei der Verwendung von Cookies sind Ver&auml;nderungen bei Facebook nie auszuschlie&szlig;en.</span></p>
            //                                 <p><span style="font-weight: 400;">Sofern Sie bei Facebook angemeldet sind, k&ouml;nnen Sie Ihre Einstellungen f&uuml;r Werbeanzeigen unter</span><a href="https://www.facebook.com/ads/preferences/?entry_product=ad_settings_screen"> <span style="font-weight: 400;">https://www.facebook.com/ads/preferences/?entry_product=ad_settings_screen</span></a><span style="font-weight: 400;"> selbst ver&auml;ndern. Falls Sie kein Facebook-User sind, k&ouml;nnen Sie auf</span><a href="http://www.youronlinechoices.com/de/praferenzmanagement/?tid=311253188"> <span style="font-weight: 400;">http://www.youronlinechoices.com/de/praferenzmanagement/</span></a><span style="font-weight: 400;"> grunds&auml;tzlich Ihre nutzungsbasierte Online-Werbung verwalten. Dort haben Sie die M&ouml;glichkeit, Anbieter zu deaktivieren bzw. zu aktivieren.</span></p>
            //                                 <p><span style="font-weight: 400;">Wenn Sie mehr &uuml;ber den Datenschutz von Facebook erfahren wollen, empfehlen wir Ihnen die eigenen Datenrichtlinien des Unternehmens auf</span><a href="https://www.facebook.com/policy.php"> <span style="font-weight: 400;">https://www.facebook.com/policy.php</span></a><span style="font-weight: 400;">.</span></p>
            //                                 <h2>Google Tag Manager Datenschutzerkl&auml;rung</h2>
            //                                 <p><span style="font-weight: 400;">F&uuml;r unsere Website verwenden wir den Google Tag Manager des Unternehmens Google Inc. F&uuml;r den europ&auml;ischen Raum ist das Unternehmen Google Ireland Limited (Gordon House, Barrow Street Dublin 4, Irland) f&uuml;r alle Google-Dienste verantwortlich. Dieser Tag Manager ist eines von vielen hilfreichen Marketing-Produkten von Google. &Uuml;ber den Google Tag Manager k&ouml;nnen wir Code-Abschnitte von diversen Trackingtools, die wir auf unserer Webseite verwenden, zentral einbauen und verwalten.</span></p>
            //                                 <p><span style="font-weight: 400;">In dieser Datenschutzerkl&auml;rung wollen wir Ihnen genauer erkl&auml;ren was der Google Tag Manager macht, warum wir ihn verwenden und in welcher Form Daten verarbeitet werden.</span></p>
            //                                 <h3>Was ist der Google Tag Manager?</h3>
            //                                 <p><span style="font-weight: 400;">Der Google Tag Manager ist ein Organisationstool, mit dem wir Webseiten-Tags zentral und &uuml;ber eine Benutzeroberfl&auml;che einbinden und verwalten k&ouml;nnen. Als Tags bezeichnet man kleine Code-Abschnitte, die beispielsweise Ihre Aktivit&auml;ten auf unserer Webseite aufzeichnen (tracken). Daf&uuml;r werden JavaScript-Code-Abschnitte in den Quelltext unserer Seite eingesetzt. Die Tags stammen oft von google-internen Produkten wie Google Ads oder Google Analytics, aber auch Tags von anderen Unternehmen k&ouml;nnen &uuml;ber den Manager eingebunden und verwaltet werden. Solche Tags &uuml;bernehmen unterschiedliche Aufgaben. Sie k&ouml;nnen Browserdaten sammeln, Marketingtools mit Daten f&uuml;ttern, Buttons einbinden, Cookies setzen und auch Nutzer &uuml;ber mehrere Webseiten hinweg verfolgen.</span></p>
            //                                 <h3>Warum verwenden wir den Google Tag Manager f&uuml;r unserer Webseite?</h3>
            //                                 <p><span style="font-weight: 400;">Wie sagt man so sch&ouml;n: Organisation ist die halbe Miete! Und das betrifft nat&uuml;rlich auch die Pflege unserer Webseite. Um unsere Webseite f&uuml;r Sie und alle Menschen, die sich f&uuml;r unsere Produkte und Dienstleistungen interessieren, so gut wie m&ouml;glich zu gestalten, brauchen wir diverse Trackingtools wie beispielsweise Google Analytics. Die erhobenen Daten dieser Tools zeigen uns, was Sie am meisten interessiert, wo wir unsere Leistungen verbessern k&ouml;nnen und welchen Menschen wir unsere Angebote noch zeigen sollten. Und damit dieses Tracking funktioniert, m&uuml;ssen wir entsprechende JavaScript-Codes in unsere Webseite einbinden. Grunds&auml;tzlich k&ouml;nnten wir jeden Code-Abschnitt der einzelnen Tracking-Tools separat in unseren Quelltext einbauen. Das erfordert allerdings relativ viel Zeit und man verliert leicht den &Uuml;berblick. Darum n&uuml;tzen wir den Google Tag Manager. Wir k&ouml;nnen die n&ouml;tigen Skripte einfach einbauen und von einem Ort aus verwalten. Zudem bietet der Google Tag Manager eine leicht zu bedienende Benutzeroberfl&auml;che und man ben&ouml;tigt keine Programmierkenntnisse. So schaffen wir es, Ordnung in unserem Tag-Dschungel zu halten.</span></p>
            //                                 <h3>Welche Daten werden vom Google Tag Manager gespeichert?</h3>
            //                                 <p><span style="font-weight: 400;">Der Tag Manager selbst ist eine Domain, die keine Cookies setzt und keine Daten speichert. Er fungiert als blo&szlig;er &bdquo;Verwalter&ldquo; der implementierten Tags. Die Daten erfassen die einzelnen Tags der unterschiedlichen Web-Analysetools. Die Daten werden im Google Tag Manager quasi zu den einzelnen Tracking-Tools durchgeschleust und nicht gespeichert.</span></p>
            //                                 <p><span style="font-weight: 400;">Ganz anders sieht das allerdings mit den eingebundenen Tags der verschiedenen Web-Analysetools, wie zum Beispiel Google Analytics, aus. Je nach Analysetool werden meist mit Hilfe von Cookies verschiedene Daten &uuml;ber Ihr Webverhalten gesammelt, gespeichert und verarbeitet. Daf&uuml;r lesen Sie bitte unsere Datenschutztexte zu den einzelnen Analyse- und Trackingtools, die wir auf unserer Webseite verwenden.</span></p>
            //                                 <p><span style="font-weight: 400;">In den Kontoeinstellungen des Tag Managers haben wir Google erlaubt, dass Google anonymisierte Daten von uns erh&auml;lt. Dabei handelt es sich aber nur um die Verwendung und Nutzung unseres Tag Managers und nicht um Ihre Daten, die &uuml;ber die Code-Abschnitte gespeichert werden. Wir erm&ouml;glichen Google und anderen, ausgew&auml;hlte Daten in anonymisierter Form zu erhalten. Wir stimmen somit der anonymen Weitergabe unseren Website-Daten zu. Welche zusammengefassten und anonymen Daten genau weitergeleitet werden, konnten wir &ndash; trotz langer Recherche &ndash; nicht in Erfahrung bringen. Auf jeden Fall l&ouml;scht Google dabei alle Infos, die unsere Webseite identifizieren k&ouml;nnten. Google fasst die Daten mit Hunderten anderen anonymen Webseiten-Daten zusammen und erstellt, im Rahmen von Benchmarking-Ma&szlig;nahmen, Usertrends. Bei Benchmarking werden eigene Ergebnisse mit jenen der Mitbewerber verglichen. Auf Basis der erhobenen Informationen k&ouml;nnen Prozesse optimiert werden.</span></p>
            //                                 <h3>Wie lange und wo werden die Daten gespeichert?</h3>
            //                                 <p><span style="font-weight: 400;">Wenn Google Daten speichert, dann werden diese Daten auf den eigenen Google-Servern gespeichert. Die Server sind auf der ganzen Welt verteilt. Die meisten befinden sich in Amerika. Unter</span><a href="https://www.google.com/about/datacenters/inside/locations/?hl=de"> <span style="font-weight: 400;">https://www.google.com/about/datacenters/inside/locations/?hl=de</span></a><span style="font-weight: 400;"> k&ouml;nnen Sie genau nachlesen, wo sich die Google-Server befinden.</span></p>
            //                                 <p><span style="font-weight: 400;">Wie lange die einzelnen Tracking-Tools Daten von Ihnen speichern, entnehmen Sie unseren individuellen Datenschutztexten zu den einzelnen Tools.</span></p>
            //                                 <h3>Wie kann ich meine Daten l&ouml;schen bzw. die Datenspeicherung verhindern?</h3>
            //                                 <p><span style="font-weight: 400;">Der Google Tag Manager selbst setzt keine Cookies, sondern verwaltet Tags verschiedener Tracking-Webseiten. In unseren Datenschutztexten zu den einzelnen Tracking-Tools, finden Sie detaillierte Informationen wie Sie Ihre Daten l&ouml;schen bzw. verwalten k&ouml;nnen.</span></p>
            // <p><span style="font-weight: 400;">Google ist aktiver Teilnehmer beim EU-U.S. Privacy Shield Framework, wodurch der korrekte und sichere Datentransfer pers&ouml;nlicher Daten geregelt wird. Mehr Informationen dazu finden Sie auf</span><a href="https://www.privacyshield.gov/participant?id=a2zt000000001L5AAI"> <span style="font-weight: 400;">https://www.privacyshield.gov/participant?id=a2zt000000001L5AAI&amp;tid=311253188</span></a><span style="font-weight: 400;">. Wenn Sie mehr &uuml;ber den Google Tag Manager erfahren wollen, empfehlen wir Ihnen die FAQs unter</span><a href="https://www.google.com/intl/de/tagmanager/faq.html"> <span style="font-weight: 400;">https://www.google.com/intl/de/tagmanager/faq.html</span></a><span style="font-weight: 400;">.</span></p>',
            //                 'meta_data'  => 'Test',
            //                 'language'   => 'en',
            //                 'version'    => 'v1',
            //                 'created_at' => now(),
            //                 'updated_at' => now(),
            //             ],
            //             [
            //                 'id'         => 2,
            //                 'title'      => 'AGB',
            //                 'slug'       => 'terms-of-use',
            //                 'body'       => '<p><strong>Allgemeine Nutzungsbedingungen f&uuml;r die Talkila Social Media Online Plattform&nbsp;</strong></p>'
            // . '<ol>'
            // . '<li><strong>Geltungsbereich der allgemeine Nutzungsbedingungen</strong>'
            // . '<ol>'
            // . '<li>Diese allgemeine Nutzungsbedingungen gelten f&uuml;r die Benutzung der Social Media Online Plattform Talkila durch Anbieter und Nutzer (&bdquo;Anbieter&ldquo; und &bdquo;Nutzer&ldquo; werden nachfolgend weiterhin einzeln &bdquo;Kunde&ldquo; oder gemeinsam &bdquo;Kunden&ldquo; genannt)</li>'
            // . '<li>Die Talkila Social Media Online Plattform wird betrieben von<br />'
            // . 'romic WebConsulting<br />'
            // . 'Berlinerstra&szlig;e 1b<br />'
            // . '50259 Pulheim<br />'
            // . '<br />'
            // . 'Gesch&auml;ftsf&uuml;hrer:<br />'
            // . 'Jurica Romic<br />'
            // . 'USt-ID: DE278646655<br />'
            // . 'Tel: 0152 / 288 70 381<br />'
            // . 'E-Mail: <a href="mailto:talkila@blazingsun.space">talkila@blazingsun.space</a></li>'
            // . '</ol>'
            // . '</li>'
            // . '<li><strong>Vertragsschluss und Leistungen</strong>'
            // . '<ol>'
            // . '<li>TALKILA bietet ihren Kunden die Nutzung einer Social Media Online Plattform f&uuml;r bezahlte Internet-Telefonie an. TALKILA erm&ouml;glicht Anbieter und Nutzer, sich zwecks Informationenaustausch &uuml;ber Video- und Audio- Internet-Telefonie (sog. &bdquo;Talks&ldquo;) zu vernetzen.</li>'
            // . '<li>Durch Abschluss des Online-Registrierungsvorgangs und Erstellung eines Profils kommt ein Nutzungsvertrag mit TALKILA zustande. Gegenstand des Nutzungsvertrages ist die kostenlose Nutzung des Profils.</li>'
            // . '<li>F&uuml;r die Erstellung eines Profils ist die Erstellung eines Benutzeraccounts erforderlich. Dieses besteht aus einem Benutzernamen und einem Kennwort (nachfolgend &bdquo;Log-in-Daten&ldquo; genannt). Erstellung eines Benutzeraccounts ist kostenlos.&nbsp;</li>'
            // . '<li>Die Erstellung eines Accounts ist nur unter Angabe einer aktuellen E-Mail-Adresse des Kunden m&ouml;glich. Diese E-Mail-Adresse dient zugleich der Kommunikation mit TALKILA. TALKILA bietet ihren Kunden weiterhin die M&ouml;glichkeit an, sich mit einem g&uuml;ltigen Google Account oder Facebook Account anzumelden. Die Kommunikation mit dem Kunden erfolgt in diesem Falle an der, in dem entsprechenden Account angegebenen E-Mail-Adresse.&nbsp;</li>'
            // . '<li>Der Kunde sichert zu, dass die bei Erstellung seines Accounts verwendeten Daten (nachfolgend &bdquo;Account-Daten&ldquo; genannt) zutreffend und vollst&auml;ndig sind. Die Nutzung von Pseudonymen ist unzul&auml;ssig und f&uuml;hrt zur L&ouml;schung des Accounts durch TALKILA.&nbsp;&nbsp;</li>'
            // . '<li>Jede unbeschr&auml;nkt gesch&auml;ftsf&auml;hige nat&uuml;rliche Person kann sich bei TALKILA anmelden und einen Account erstellen. Juristische Personen k&ouml;nnen ebenfalls einen Firmenaccount erstellen.</li>'
            // . '<li>Bei der Anmeldung eines Kunden als Anbieter auf der Online Plattform, unterliegt seinen Account eine zus&auml;tzliche Verifizierung. Die Verifizierung des Accounts ist f&uuml;r den Kunden kostenlos und erfolgt durch Hochladen seines Personalausweises.&nbsp;&nbsp;&nbsp;</li>'
            // . '<li>TALKILA ist nicht verpflichtet mit jedem Interessenten einen Nutzungsvertrag mit zu schlie&szlig;en. Somit ist TALKILA berechtigt, die Anmeldung eines Kunden zu verweigern. TALKILA beh&auml;lt sich ferner das Recht, den Zugang zu der Social Media Plattform eines Kunden zu sperren sowie gegebenenfalls den Nutzungsvertrag mit sofortiger Wirkung zu k&uuml;ndigen, wenn der Verdacht besteht, dass sein Handeln gegen geltenden Recht oder Rechte Dritter versto&szlig;en hat. Es besteht kein Anspruch des Nutzers auf Aufrechterhaltung einzelner Funktionalit&auml;ten des Portals.</li>'
            // . '<li>Vertragssprache ist ausschlie&szlig;lich Deutsch.</li>'
            // . '<li>TALKILA stellt lediglich Online Plattform Leistungen und Zahlungsabwicklung zwischen Nutzern und Anbietern bereit. Die von den Anbietern auf der Online Plattform angebotenen Leistungen, erbringen die Anbieter gegen&uuml;ber den Nutzern ausschlie&szlig;lich in eigenem Namen und auf eigene Verantwortung.&nbsp;</li>'
            // . '<li>Bei jedweder Kommunikation der Kunden mit anderen Kunden entstandenen etwaigen Vertragsbeziehungen binden ausschlie&szlig;lich die in dieser Kommunikation beteiligten Kunden. TALKILA ist weder Stellvertreter Ihrer Kunden, noch wird TALKILA selbst Vertragspartner. TALKILA ist somit weder an der Erbringung solcher Leistungen verpflichtet, die durch die Kommunikation zwischen ihren Kunden entstanden sind, noch schuldet TALKILA die Erf&uuml;llung jeglicher Leistungen, die mit den oben genannten Leistungen verbunden sein k&ouml;nnen.</li>'
            // . '<li>TALKILA sichert eine mittlere j&auml;hrliche technische Verf&uuml;gbarkeit der Online Plattform von 95 Prozent zu. TALKILA beh&auml;lt sich das Recht, die Online Plattform zum Zwecke technischer &Uuml;berpr&uuml;fung, Wartung und Aktualisierung abzuschalten. Jeder Kunde erteilt TALKILA eine Einwilligung zur Abschaltung der Plattform aus den oben genannten Zwecken mit dem Vertragsschluss. Diese Einwilligung gilt ebenfalls f&uuml;r unangek&uuml;ndigte und kurzfristige Abschaltungen, die f&uuml;r die technische Wartung und Instandhaltung der Online Plattform erforderlich sind. Soweit m&ouml;glich, nimmt TALKILA solche Abschaltungen zu Uhrzeiten vor, wenn der Trafik auf der Plattform m&ouml;glichst niedrig ist.</li>'
            // . '<li>TALKILA haftet nicht f&uuml;r Ausf&auml;lle der Online Plattform aufgrund von h&ouml;herer Gewalt, Energie- oder Rohstoffmangel, Unterbrechung der Energiezufuhr, Arbeitsk&auml;mpfen, beh&ouml;rdlichen oder hoheitlichen Ma&szlig;nahmen.</li>'
            // . '</ol>'
            // . '</li>'
            // . '<li><strong>Mitwirkungspflichten des Kunden&nbsp;</strong>'
            // . '<ol>'
            // . '<li>Der Kunde verpflichtet sich, bei der Erstellung und Verwendung eigener Inhalte geltendes Recht (z.B. Straf-, Wettbewerbs- und Jugendschutzrecht) zu beachten und keine Rechte Dritter (z.B. Namens-, Marken-, Urheber- und Datenschutzrechte) zu verletzen.</li>'
            // . '<li>Der Kunde verpflichtet sich gegen&uuml;ber TALKILA, dass jedwede Inhalte, die in das Portal eingestellt werden, weder durch ihren Inhalt oder die Form gegen geltendes Recht oder die guten Sitten versto&szlig;en. Das Gleiche gilt f&uuml;r das Setzen von externen Links. Nicht erlaubt ist insbesondere das Verbreiten von Inhalten, die'
            // . '<ol>'
            // . '<li>Rassismus</li>'
            // . '<li>Gewaltverherrlichung und Extremismus irgendwelcher Art</li>'
            // . '<li>Aufrufe und Anstiftung zu Straftaten und Gesetzesverst&ouml;&szlig;en, Drohungen gegen Leib, Leben oder Eigentum</li>'
            // . '<li>Hetzen gegen Personen oder Unternehmen</li>'
            // . '<li>pers&ouml;nlichkeitsverletzende &Auml;u&szlig;erungen, Verleumdung, Ehrverletzung und &uuml;ble Nachrede von Nutzern und Dritten sowie Verst&ouml;&szlig;e gegen das Lauterkeitsrecht</li>'
            // . '<li>urheberrechtsverletzende Inhalte oder andere Verletzungen von Immaterialg&uuml;terrechten</li>'
            // . '<li>sexuelle Bel&auml;stigung von Nutzerinnen und Nutzern und Dritten</li>'
            // . '<li>Pornografie</li>'
            // . '<li>anst&ouml;&szlig;ige, sexistische, obsz&ouml;ne, vulg&auml;re, abscheuliche oder ekelerregende Materialien und Ausdrucksweisen<br />'
            // . 'darstellen, betreffen oder beinhalten.</li>'
            // . '</ol>'
            // . '</li>'
            // . '<li><strong>Urheberrechtlich gesch&uuml;tzte Inhalte d&uuml;rfen ohne Zustimmung des jeweiligen Rechteinhabers nur im Rahmen des anwendbaren Zitatrechts w&ouml;rtlich in Beitr&auml;ge aufgenommen werden. Die Verbreitung und/oder &ouml;ffentliche Wiedergabe von jedweden Inhalten des Online Portals ohne Einwilligung durch TALKILA ist untersagt.</strong></li>'
            // . '</ol>'
            // . '</li>'
            // . '</ol>'
            // . '<p>&nbsp;</p>'
            // . '<p>&nbsp;</p>'
            // . '<p>&nbsp;</p>',
            //                 'meta_data'  => 'TALKILA AGB',
            //                 'language'   => 'de',
            //                 'version'    => 'v1',
            //                 'created_at' => now(),
            //                 'updated_at' => now(),
            //             ],
            //             [
            //                 'id'         => 3,
            //                 'title'      => 'Faq',
            //                 'slug'       => 'faq',
            //                 'body'       => 'Test',
            //                 'meta_data'  => 'Test',
            //                 'language'   => 'en',
            //                 'version'    => 'v1',
            //                 'created_at' => now(),
            //                 'updated_at' => now(),
            //             ],
            [
                'id' => 4,
                'title' => 'Terms of Use',
                'slug' => 'terms-of-use',
                'body' => '<p><strong>Allgemeine Nutzungsbedingungen f&uuml;r die Talkila Social Media Online Plattform&nbsp;</strong></p>
<ol>
<li><strong>Geltungsbereich der allgemeine Nutzungsbedingungen</strong>
<ol>
<li>Diese allgemeine Nutzungsbedingungen gelten f&uuml;r die Benutzung der Social Media Online Plattform Talkila durch Anbieter und Nutzer (&bdquo;Anbieter&ldquo; und &bdquo;Nutzer&ldquo; werden nachfolgend weiterhin einzeln &bdquo;Kunde&ldquo; oder gemeinsam &bdquo;Kunden&ldquo; genannt)</li>
<li>Die Talkila Social Media Online Plattform wird betrieben von<br />
romic WebConsulting<br />
Berlinerstra&szlig;e 1b<br />
50259 Pulheim<br />
<br />
Gesch&auml;ftsf&uuml;hrer:<br />
Jurica Romic<br />
USt-ID: DE278646655<br />
Tel: 0152 / 288 70 381<br />
E-Mail: <a href="mailto:talkila@blazingsun.space">talkila@blazingsun.space</a></li>
</ol>
</li>
<li><strong>Vertragsschluss und Leistungen</strong>
<ol>
<li>TALKILA bietet ihren Kunden die Nutzung einer Social Media Online Plattform f&uuml;r bezahlte Internet-Telefonie an. TALKILA erm&ouml;glicht Anbieter und Nutzer, sich zwecks Informationenaustausch &uuml;ber Video- und Audio- Internet-Telefonie (sog. &bdquo;Talks&ldquo;) zu vernetzen.</li>
<li>Durch Abschluss des Online-Registrierungsvorgangs und Erstellung eines Profils kommt ein Nutzungsvertrag mit TALKILA zustande. Gegenstand des Nutzungsvertrages ist die kostenlose Nutzung des Profils.</li>
<li>F&uuml;r die Erstellung eines Profils ist die Erstellung eines Benutzeraccounts erforderlich. Dieses besteht aus einem Benutzernamen und einem Kennwort (nachfolgend &bdquo;Log-in-Daten&ldquo; genannt). Erstellung eines Benutzeraccounts ist kostenlos.&nbsp;</li>
<li>Die Erstellung eines Accounts ist nur unter Angabe einer aktuellen E-Mail-Adresse des Kunden m&ouml;glich. Diese E-Mail-Adresse dient zugleich der Kommunikation mit TALKILA. TALKILA bietet ihren Kunden weiterhin die M&ouml;glichkeit an, sich mit einem g&uuml;ltigen Google Account oder Facebook Account anzumelden. Die Kommunikation mit dem Kunden erfolgt in diesem Falle an der, in dem entsprechenden Account angegebenen E-Mail-Adresse.&nbsp;</li>
<li>Der Kunde sichert zu, dass die bei Erstellung seines Accounts verwendeten Daten (nachfolgend &bdquo;Account-Daten&ldquo; genannt) zutreffend und vollst&auml;ndig sind. Die Nutzung von Pseudonymen ist unzul&auml;ssig und f&uuml;hrt zur L&ouml;schung des Accounts durch TALKILA.&nbsp;&nbsp;</li>
<li>Jede unbeschr&auml;nkt gesch&auml;ftsf&auml;hige nat&uuml;rliche Person kann sich bei TALKILA anmelden und einen Account erstellen. Juristische Personen k&ouml;nnen ebenfalls einen Firmenaccount erstellen.</li>
<li>Bei der Anmeldung eines Kunden als Anbieter auf der Online Plattform, unterliegt seinen Account eine zus&auml;tzliche Verifizierung. Die Verifizierung des Accounts ist f&uuml;r den Kunden kostenlos und erfolgt durch Hochladen seines Personalausweises.&nbsp;&nbsp;&nbsp;</li>
<li>TALKILA ist nicht verpflichtet mit jedem Interessenten einen Nutzungsvertrag mit zu schlie&szlig;en. Somit ist TALKILA berechtigt, die Anmeldung eines Kunden zu verweigern. TALKILA beh&auml;lt sich ferner das Recht, den Zugang zu der Social Media Plattform eines Kunden zu sperren sowie gegebenenfalls den Nutzungsvertrag mit sofortiger Wirkung zu k&uuml;ndigen, wenn der Verdacht besteht, dass sein Handeln gegen geltenden Recht oder Rechte Dritter versto&szlig;en hat. Es besteht kein Anspruch des Nutzers auf Aufrechterhaltung einzelner Funktionalit&auml;ten des Portals.</li>
<li>Vertragssprache ist ausschlie&szlig;lich Deutsch.</li>
<li>TALKILA stellt lediglich Online Plattform Leistungen und Zahlungsabwicklung zwischen Nutzern und Anbietern bereit. Die von den Anbietern auf der Online Plattform angebotenen Leistungen, erbringen die Anbieter gegen&uuml;ber den Nutzern ausschlie&szlig;lich in eigenem Namen und auf eigene Verantwortung.&nbsp;</li>
<li>Bei jedweder Kommunikation der Kunden mit anderen Kunden entstandenen etwaigen Vertragsbeziehungen binden ausschlie&szlig;lich die in dieser Kommunikation beteiligten Kunden. TALKILA ist weder Stellvertreter Ihrer Kunden, noch wird TALKILA selbst Vertragspartner. TALKILA ist somit weder an der Erbringung solcher Leistungen verpflichtet, die durch die Kommunikation zwischen ihren Kunden entstanden sind, noch schuldet TALKILA die Erf&uuml;llung jeglicher Leistungen, die mit den oben genannten Leistungen verbunden sein k&ouml;nnen.</li>
<li>TALKILA sichert eine mittlere j&auml;hrliche technische Verf&uuml;gbarkeit der Online Plattform von 95 Prozent zu. TALKILA beh&auml;lt sich das Recht, die Online Plattform zum Zwecke technischer &Uuml;berpr&uuml;fung, Wartung und Aktualisierung abzuschalten. Jeder Kunde erteilt TALKILA eine Einwilligung zur Abschaltung der Plattform aus den oben genannten Zwecken mit dem Vertragsschluss. Diese Einwilligung gilt ebenfalls f&uuml;r unangek&uuml;ndigte und kurzfristige Abschaltungen, die f&uuml;r die technische Wartung und Instandhaltung der Online Plattform erforderlich sind. Soweit m&ouml;glich, nimmt TALKILA solche Abschaltungen zu Uhrzeiten vor, wenn der Trafik auf der Plattform m&ouml;glichst niedrig ist.</li>
<li>TALKILA haftet nicht f&uuml;r Ausf&auml;lle der Online Plattform aufgrund von h&ouml;herer Gewalt, Energie- oder Rohstoffmangel, Unterbrechung der Energiezufuhr, Arbeitsk&auml;mpfen, beh&ouml;rdlichen oder hoheitlichen Ma&szlig;nahmen.</li>
</ol>
</li>
<li><strong>Mitwirkungspflichten des Kunden&nbsp;</strong>
<ol>
<li>Der Kunde verpflichtet sich, bei der Erstellung und Verwendung eigener Inhalte geltendes Recht (z.B. Straf-, Wettbewerbs- und Jugendschutzrecht) zu beachten und keine Rechte Dritter (z.B. Namens-, Marken-, Urheber- und Datenschutzrechte) zu verletzen.</li>
<li>Der Kunde verpflichtet sich gegen&uuml;ber TALKILA, dass jedwede Inhalte, die in das Portal eingestellt werden, weder durch ihren Inhalt oder die Form gegen geltendes Recht oder die guten Sitten versto&szlig;en. Das Gleiche gilt f&uuml;r das Setzen von externen Links. Nicht erlaubt ist insbesondere das Verbreiten von Inhalten, die
<ol>
<li>Rassismus</li>
<li>Gewaltverherrlichung und Extremismus irgendwelcher Art</li>
<li>Aufrufe und Anstiftung zu Straftaten und Gesetzesverst&ouml;&szlig;en, Drohungen gegen Leib, Leben oder Eigentum</li>
<li>Hetzen gegen Personen oder Unternehmen</li>
<li>pers&ouml;nlichkeitsverletzende &Auml;u&szlig;erungen, Verleumdung, Ehrverletzung und &uuml;ble Nachrede von Nutzern und Dritten sowie Verst&ouml;&szlig;e gegen das Lauterkeitsrecht</li>
<li>urheberrechtsverletzende Inhalte oder andere Verletzungen von Immaterialg&uuml;terrechten</li>
<li>sexuelle Bel&auml;stigung von Nutzerinnen und Nutzern und Dritten</li>
<li>Pornografie</li>
<li>anst&ouml;&szlig;ige, sexistische, obsz&ouml;ne, vulg&auml;re, abscheuliche oder ekelerregende Materialien und Ausdrucksweisen<br />
darstellen, betreffen oder beinhalten.</li>
</ol>
</li>
<li><strong>Urheberrechtlich gesch&uuml;tzte Inhalte d&uuml;rfen ohne Zustimmung des jeweiligen Rechteinhabers nur im Rahmen des anwendbaren Zitatrechts w&ouml;rtlich in Beitr&auml;ge aufgenommen werden. Die Verbreitung und/oder &ouml;ffentliche Wiedergabe von jedweden Inhalten des Online Portals ohne Einwilligung durch TALKILA ist untersagt.</strong></li>
</ol>
</li>
</ol>',
                'meta_data' => 'Terms of Use',
                'language' => 'en',
                'version' => 'v1',
                'created_at' => now(),
                'updated_at' => now(),
            ],
            [
                'id' => 5,
                'title' => 'Pravila i uslovi korišćenja',
                'slug' => 'terms-of-use',
                'body' => '<p><strong>Allgemeine Nutzungsbedingungen f&uuml;r die Talkila Social Media Online Plattform&nbsp;</strong></p>
                                <ol>
                                <li><strong>Geltungsbereich der allgemeine Nutzungsbedingungen</strong>
                                <ol>
                                <li>Diese allgemeine Nutzungsbedingungen gelten f&uuml;r die Benutzung der Social Media Online Plattform Talkila durch Anbieter und Nutzer (&bdquo;Anbieter&ldquo; und &bdquo;Nutzer&ldquo; werden nachfolgend weiterhin einzeln &bdquo;Kunde&ldquo; oder gemeinsam &bdquo;Kunden&ldquo; genannt)</li>
                                <li>Die Talkila Social Media Online Plattform wird betrieben von<br />
                                romic WebConsulting<br />
                                Berlinerstra&szlig;e 1b<br />
                                50259 Pulheim<br />
                                <br />
                                Gesch&auml;ftsf&uuml;hrer:<br />
                                Jurica Romic<br />
                                USt-ID: DE278646655<br />
                                Tel: 0152 / 288 70 381<br />
                                E-Mail: <a href="mailto:talkila@blazingsun.space">talkila@blazingsun.space</a></li>
                                </ol>
                                </li>
                                <li><strong>Vertragsschluss und Leistungen</strong>
                                <ol>
                                <li>TALKILA bietet ihren Kunden die Nutzung einer Social Media Online Plattform f&uuml;r bezahlte Internet-Telefonie an. TALKILA erm&ouml;glicht Anbieter und Nutzer, sich zwecks Informationenaustausch &uuml;ber Video- und Audio- Internet-Telefonie (sog. &bdquo;Talks&ldquo;) zu vernetzen.</li>
                                <li>Durch Abschluss des Online-Registrierungsvorgangs und Erstellung eines Profils kommt ein Nutzungsvertrag mit TALKILA zustande. Gegenstand des Nutzungsvertrages ist die kostenlose Nutzung des Profils.</li>
                                <li>F&uuml;r die Erstellung eines Profils ist die Erstellung eines Benutzeraccounts erforderlich. Dieses besteht aus einem Benutzernamen und einem Kennwort (nachfolgend &bdquo;Log-in-Daten&ldquo; genannt). Erstellung eines Benutzeraccounts ist kostenlos.&nbsp;</li>
                                <li>Die Erstellung eines Accounts ist nur unter Angabe einer aktuellen E-Mail-Adresse des Kunden m&ouml;glich. Diese E-Mail-Adresse dient zugleich der Kommunikation mit TALKILA. TALKILA bietet ihren Kunden weiterhin die M&ouml;glichkeit an, sich mit einem g&uuml;ltigen Google Account oder Facebook Account anzumelden. Die Kommunikation mit dem Kunden erfolgt in diesem Falle an der, in dem entsprechenden Account angegebenen E-Mail-Adresse.&nbsp;</li>
                                <li>Der Kunde sichert zu, dass die bei Erstellung seines Accounts verwendeten Daten (nachfolgend &bdquo;Account-Daten&ldquo; genannt) zutreffend und vollst&auml;ndig sind. Die Nutzung von Pseudonymen ist unzul&auml;ssig und f&uuml;hrt zur L&ouml;schung des Accounts durch TALKILA.&nbsp;&nbsp;</li>
                                <li>Jede unbeschr&auml;nkt gesch&auml;ftsf&auml;hige nat&uuml;rliche Person kann sich bei TALKILA anmelden und einen Account erstellen. Juristische Personen k&ouml;nnen ebenfalls einen Firmenaccount erstellen.</li>
                                <li>Bei der Anmeldung eines Kunden als Anbieter auf der Online Plattform, unterliegt seinen Account eine zus&auml;tzliche Verifizierung. Die Verifizierung des Accounts ist f&uuml;r den Kunden kostenlos und erfolgt durch Hochladen seines Personalausweises.&nbsp;&nbsp;&nbsp;</li>
                                <li>TALKILA ist nicht verpflichtet mit jedem Interessenten einen Nutzungsvertrag mit zu schlie&szlig;en. Somit ist TALKILA berechtigt, die Anmeldung eines Kunden zu verweigern. TALKILA beh&auml;lt sich ferner das Recht, den Zugang zu der Social Media Plattform eines Kunden zu sperren sowie gegebenenfalls den Nutzungsvertrag mit sofortiger Wirkung zu k&uuml;ndigen, wenn der Verdacht besteht, dass sein Handeln gegen geltenden Recht oder Rechte Dritter versto&szlig;en hat. Es besteht kein Anspruch des Nutzers auf Aufrechterhaltung einzelner Funktionalit&auml;ten des Portals.</li>
                                <li>Vertragssprache ist ausschlie&szlig;lich Deutsch.</li>
                                <li>TALKILA stellt lediglich Online Plattform Leistungen und Zahlungsabwicklung zwischen Nutzern und Anbietern bereit. Die von den Anbietern auf der Online Plattform angebotenen Leistungen, erbringen die Anbieter gegen&uuml;ber den Nutzern ausschlie&szlig;lich in eigenem Namen und auf eigene Verantwortung.&nbsp;</li>
                                <li>Bei jedweder Kommunikation der Kunden mit anderen Kunden entstandenen etwaigen Vertragsbeziehungen binden ausschlie&szlig;lich die in dieser Kommunikation beteiligten Kunden. TALKILA ist weder Stellvertreter Ihrer Kunden, noch wird TALKILA selbst Vertragspartner. TALKILA ist somit weder an der Erbringung solcher Leistungen verpflichtet, die durch die Kommunikation zwischen ihren Kunden entstanden sind, noch schuldet TALKILA die Erf&uuml;llung jeglicher Leistungen, die mit den oben genannten Leistungen verbunden sein k&ouml;nnen.</li>
                                <li>TALKILA sichert eine mittlere j&auml;hrliche technische Verf&uuml;gbarkeit der Online Plattform von 95 Prozent zu. TALKILA beh&auml;lt sich das Recht, die Online Plattform zum Zwecke technischer &Uuml;berpr&uuml;fung, Wartung und Aktualisierung abzuschalten. Jeder Kunde erteilt TALKILA eine Einwilligung zur Abschaltung der Plattform aus den oben genannten Zwecken mit dem Vertragsschluss. Diese Einwilligung gilt ebenfalls f&uuml;r unangek&uuml;ndigte und kurzfristige Abschaltungen, die f&uuml;r die technische Wartung und Instandhaltung der Online Plattform erforderlich sind. Soweit m&ouml;glich, nimmt TALKILA solche Abschaltungen zu Uhrzeiten vor, wenn der Trafik auf der Plattform m&ouml;glichst niedrig ist.</li>
                                <li>TALKILA haftet nicht f&uuml;r Ausf&auml;lle der Online Plattform aufgrund von h&ouml;herer Gewalt, Energie- oder Rohstoffmangel, Unterbrechung der Energiezufuhr, Arbeitsk&auml;mpfen, beh&ouml;rdlichen oder hoheitlichen Ma&szlig;nahmen.</li>
                                </ol>
                                </li>
                                <li><strong>Mitwirkungspflichten des Kunden&nbsp;</strong>
                                <ol>
                                <li>Der Kunde verpflichtet sich, bei der Erstellung und Verwendung eigener Inhalte geltendes Recht (z.B. Straf-, Wettbewerbs- und Jugendschutzrecht) zu beachten und keine Rechte Dritter (z.B. Namens-, Marken-, Urheber- und Datenschutzrechte) zu verletzen.</li>
                                <li>Der Kunde verpflichtet sich gegen&uuml;ber TALKILA, dass jedwede Inhalte, die in das Portal eingestellt werden, weder durch ihren Inhalt oder die Form gegen geltendes Recht oder die guten Sitten versto&szlig;en. Das Gleiche gilt f&uuml;r das Setzen von externen Links. Nicht erlaubt ist insbesondere das Verbreiten von Inhalten, die
                                <ol>
                                <li>Rassismus</li>
                                <li>Gewaltverherrlichung und Extremismus irgendwelcher Art</li>
                                <li>Aufrufe und Anstiftung zu Straftaten und Gesetzesverst&ouml;&szlig;en, Drohungen gegen Leib, Leben oder Eigentum</li>
                                <li>Hetzen gegen Personen oder Unternehmen</li>
                                <li>pers&ouml;nlichkeitsverletzende &Auml;u&szlig;erungen, Verleumdung, Ehrverletzung und &uuml;ble Nachrede von Nutzern und Dritten sowie Verst&ouml;&szlig;e gegen das Lauterkeitsrecht</li>
                                <li>urheberrechtsverletzende Inhalte oder andere Verletzungen von Immaterialg&uuml;terrechten</li>
                                <li>sexuelle Bel&auml;stigung von Nutzerinnen und Nutzern und Dritten</li>
                                <li>Pornografie</li>
                                <li>anst&ouml;&szlig;ige, sexistische, obsz&ouml;ne, vulg&auml;re, abscheuliche oder ekelerregende Materialien und Ausdrucksweisen<br />
                                darstellen, betreffen oder beinhalten.</li>
                                </ol>
                                </li>
                                <li><strong>Urheberrechtlich gesch&uuml;tzte Inhalte d&uuml;rfen ohne Zustimmung des jeweiligen Rechteinhabers nur im Rahmen des anwendbaren Zitatrechts w&ouml;rtlich in Beitr&auml;ge aufgenommen werden. Die Verbreitung und/oder &ouml;ffentliche Wiedergabe von jedweden Inhalten des Online Portals ohne Einwilligung durch TALKILA ist untersagt.</strong></li>
                                </ol>
                                </li>
                                </ol>',
                'meta_data' => 'Pravila i uslovi korišćenja',
                'language' => 'hr',
                'version' => 'v1',
                'created_at' => now(),
                'updated_at' => now(),
            ],
            [
                'id' => 6,
                'title' => 'Datenschutz',
                'slug' => 'privacy-policy',
                'body' => '<h1><strong>Datenschutzerkl&auml;rung</strong></h1>
                                <h2>Begriffsbestimmung</h2>
                                <p>Nach Art. 4 Nr. 1 DSGVO sind personenbezogene Daten alle Informationen, die sich auf eine identifizierte oder identifizierbare nat&uuml;rliche Person beziehen; als identifizierbar wird eine nat&uuml;rliche Person angesehen, die direkt oder indirekt, insbesondere mittels Zuordnung zu einer Kennung wie einem Namen, zu einer Kennnummer, zu Standortdaten, zu einer Online-Kennung oder zu einem oder mehreren besonderen Merkmalen identifiziert werden kann, die Ausdruck der physischen, physiologischen, genetischen, psychischen, wirtschaftlichen, kulturellen oder sozialen Identit&auml;t dieser nat&uuml;rlichen Person sind.</p>
                                <p>Nach Art. 4 Nr. 2 DSGVO bezeichnet der Ausdruck &quot;Verarbeitung&quot; jeden mit oder ohne Hilfe automatisierter Verfahren ausgef&uuml;hrten Vorgang oder jede solche Vorgangsreihe im Zusammenhang mit personenbezogenen Daten wie das Erheben, das Erfassen, die Organisation, das Ordnen, die Speicherung, die Anpassung oder Ver&auml;nderung, das Auslesen, das Abfragen, die Verwendung, die Offenlegung durch &Uuml;bermittlung, Verbreitung oder eine andere Form der Bereitstellung, den Abgleich oder die Verkn&uuml;pfung, die Einschr&auml;nkung, das L&ouml;schen oder die Vernichtung;</p>
                                <p>Verantwortlicher</p>
                                <p>romic WebConsulting<br />
                                Berlinerstra&szlig;e 1b<br />
                                50259 Pulheim</p>
                                <p>&nbsp;</p>
                                <p>Gesch&auml;ftsf&uuml;hrer:<br />
                                Jurica Romic<br />
                                Email: jure@talkila.com</p>
                                <p>&nbsp;</p>
                                <h2>Arten von verarbeiteten Daten</h2>
                                <ul>
                                <li>Stamm-/Bestandsdaten (Name, Adresse, etc.)</li>
                                <li>Kontaktdaten (E-Mail, Telefonnummer, etc.).</li>
                                <li>Meta-/Kommunikationsdaten/Nutzungsdaten (IP-Adresse, Betriebssystem, etc.).</li>
                                <li>Sonstige, von Ihnen an uns &uuml;bermittelte personenbezogene Daten.</li>
                                </ul>
                                <p>&nbsp;</p>
                                <h3>Betroffenenrechte nach DSGVO</h3>
                                <p>Ihnen stehen laut den Bestimmungen der DSGVO grunds&auml;tzlich die folgende Rechte zu:</p>
                                <ul>
                                <li>Recht auf Berichtigung (Artikel 16 DSGVO)</li>
                                <li>Recht auf L&ouml;schung (&bdquo;Recht auf Vergessenwerden&ldquo;) (Artikel 17 DSGVO)</li>
                                <li>Recht auf Einschr&auml;nkung der Verarbeitung (Artikel 18 DSGVO)</li>
                                <li>Recht auf Benachrichtigung &ndash; Mitteilungspflicht im Zusammenhang mit der Berichtigung oder L&ouml;schung personenbezogener Daten oder der Einschr&auml;nkung der Verarbeitung (Artikel 19 DSGVO)</li>
                                <li>Recht auf Daten&uuml;bertragbarkeit (Artikel 20 DSGVO)</li>
                                <li>Widerspruchsrecht (Artikel 21 DSGVO)</li>
                                <li>Recht, nicht einer ausschlie&szlig;lich auf einer automatisierten Verarbeitung &mdash; einschlie&szlig;lich Profiling &mdash; beruhenden Entscheidung unterworfen zu werden (Artikel 22 DSGVO)</li>
                                </ul>
                                <p>Wenn Sie glauben, dass die Verarbeitung Ihrer Daten gegen das Datenschutzrecht verst&ouml;&szlig;t oder Ihre datenschutzrechtlichen Anspr&uuml;che sonst in einer Weise verletzt worden sind, k&ouml;nnen Sie sich an die<a href="https://www.bfdi.bund.de"> Bundesbeauftragte f&uuml;r den Datenschutz und die Informationsfreiheit (BfDI)</a> wenden.</p>
                                <h2><strong>&nbsp;</strong></h2>
                                <h3>Automatische Datenspeicherung</h3>
                                <p>Wenn Sie heutzutage Webseiten besuchen, werden gewisse Informationen automatisch erstellt und gespeichert, so auch auf dieser Webseite.</p>
                                <p>Wenn Sie unsere Webseite so wie jetzt gerade besuchen, speichert unser Webserver (Computer auf dem diese Webseite gespeichert ist) automatisch Daten wie</p>
                                <ul>
                                <li>die Adresse (URL) der aufgerufenen Webseite</li>
                                <li>Browser und Browserversion</li>
                                <li>das verwendete Betriebssystem</li>
                                <li>die Adresse (URL) der zuvor besuchten Seite (Referrer URL)</li>
                                <li>den Hostname und die IP-Adresse des Ger&auml;ts von welchem aus zugegriffen wird</li>
                                <li>Datum und Uhrzeit</li>
                                </ul>
                                <p>in Dateien (Webserver-Logfiles).</p>
                                <p>In der Regel werden Webserver-Logfiles zwei Wochen gespeichert und danach automatisch gel&ouml;scht. Wir geben diese Daten nicht weiter, k&ouml;nnen jedoch nicht ausschlie&szlig;en, dass diese Daten beim Vorliegen von rechtswidrigem Verhalten eingesehen werden.</p>
                                <p>&nbsp;</p>
                                <h2>Cookies</h2>
                                <p>Unsere Website verwendet HTTP-Cookies um nutzerspezifische Daten zu speichern.</p>
                                <p>Im Folgenden erkl&auml;ren wir, was Cookies sind und warum Sie genutzt werden, damit Sie die folgende Datenschutzerkl&auml;rung besser verstehen.</p>
                                <h3>Was genau sind Cookies?</h3>
                                <p>Immer wenn Sie durch das Internet surfen, verwenden Sie einen Browser. Bekannte Browser sind beispielsweise Chrome, Safari, Firefox, Internet Explorer und Microsoft Edge. Die meisten Webseiten speichern kleine Text-Dateien in Ihrem Browser. Diese Dateien nennt man Cookies.</p>
                                <p>Eines ist nicht von der Hand zu weisen: Cookies sind echt n&uuml;tzliche Helferlein. Fast alle Webseiten verwenden Cookies. Genauer gesprochen sind es HTTP-Cookies, da es auch noch andere Cookies f&uuml;r andere Anwendungsbereiche gibt. HTTP-Cookies sind kleine Dateien, die von unserer Website auf Ihrem Computer gespeichert werden. Diese Cookie-Dateien werden automatisch im Cookie-Ordner, quasi dem &ldquo;Hirn&rdquo; Ihres Browsers, untergebracht. Ein Cookie besteht aus einem Namen und einem Wert. Bei der Definition eines Cookies m&uuml;ssen zus&auml;tzlich ein oder mehrere Attribute angegeben werden.</p>
                                <p>Cookies speichern gewisse Nutzerdaten von Ihnen, wie beispielsweise Sprache oder pers&ouml;nliche Seiteneinstellungen. Wenn Sie unsere Seite wieder aufrufen, &uuml;bermittelt Ihr Browser die &bdquo;userbezogenen&ldquo; Informationen an unsere Seite zur&uuml;ck. Dank der Cookies wei&szlig; unsere Website, wer Sie sind und bietet Ihnen Ihre gewohnte Standardeinstellung. In einigen Browsern hat jedes Cookie eine eigene Datei, in anderen wie beispielsweise Firefox sind alle Cookies in einer einzigen Datei gespeichert.</p>
                                <p>Es gibt sowohl Erstanbieter Cookies als auch Drittanbieter-Cookies. Erstanbieter-Cookies werden direkt von unserer Seite erstellt, Drittanbieter-Cookies werden von Partner-Webseiten (z.B. Google Analytics) erstellt. Jedes Cookie ist individuell zu bewerten, da jedes Cookie andere Daten speichert. Auch die Ablaufzeit eines Cookies variiert von ein paar Minuten bis hin zu ein paar Jahren. Cookies sind keine Software-Programme und enthalten keine Viren, Trojaner oder andere &bdquo;Sch&auml;dlinge&ldquo;. Cookies k&ouml;nnen auch nicht auf Informationen Ihres PCs zugreifen.</p>
                                <p>So k&ouml;nnen zum Beispiel Cookie-Daten aussehen:</p>
                                <ul>
                                <li>&nbsp;Name: _ga</li>
                                <li>Ablaufzeit: 2 Jahre</li>
                                <li>Verwendung: Unterscheidung der Webseitenbesucher</li>
                                <li>Beispielhafter Wert: GA1.2.1326744211.152311253188</li>
                                </ul>
                                <p>Ein Browser sollte folgende Mindestgr&ouml;&szlig;en unterst&uuml;tzen:</p>
                                <ul>
                                <li>Ein Cookie soll mindestens 4096 Bytes enthalten k&ouml;nnen</li>
                                <li>Pro Domain sollen mindestens 50 Cookies gespeichert werden k&ouml;nnen</li>
                                <li>Insgesamt sollen mindestens 3000 Cookies gespeichert werden k&ouml;nnen</li>
                                </ul>
                                <h3>Welche Arten von Cookies gibt es?</h3>
                                <p>Die Frage welche Cookies wir im Speziellen verwenden, h&auml;ngt von den verwendeten Diensten ab und wird in der folgenden Abschnitten der Datenschutzerkl&auml;rung gekl&auml;rt. An dieser Stelle m&ouml;chten wir kurz auf die verschiedenen Arten von HTTP-Cookies eingehen.</p>
                                <p>Man kann 4 Arten von Cookies unterscheiden:</p>
                                <h4>Unbedingt notwendige Cookies</h4>
                                <p>Diese Cookies sind n&ouml;tig, um grundlegende Funktionen der Website sicherzustellen. Zum Beispiel braucht es diese Cookies, wenn ein User ein Produkt in den Warenkorb legt, dann auf anderen Seiten weitersurft und sp&auml;ter erst zur Kasse geht. Durch diese Cookies wird der Warenkorb nicht gel&ouml;scht, selbst wenn der User sein Browserfenster schlie&szlig;t.</p>
                                <h4>Funktionelle Cookies</h4>
                                <p>Diese Cookies sammeln Infos &uuml;ber das Userverhalten und ob der User etwaige Fehlermeldungen bekommt. Zudem werden mithilfe dieser Cookies auch die Ladezeit und das Verhalten der Website bei verschiedenen Browsern gemessen.</p>
                                <h4>Zielorientierte Cookies</h4>
                                <p>Diese Cookies sorgen f&uuml;r eine bessere Nutzerfreundlichkeit. Beispielsweise werden eingegebene Standorte, Schriftgr&ouml;&szlig;en oder Formulardaten gespeichert.</p>
                                <h4>Werbe-Cookies</h4>
                                <p>Diese Cookies werden auch Targeting-Cookies genannt. Sie dienen dazu dem User individuell angepasste Werbung zu liefern. Das kann sehr praktisch, aber auch sehr nervig sein.</p>
                                <p>&Uuml;blicherweise werden Sie beim erstmaligen Besuch einer Webseite gefragt, welche dieser Cookiearten Sie zulassen m&ouml;chten. Und nat&uuml;rlich wird diese Entscheidung auch in einem Cookie gespeichert.</p>
                                <p>Wie kann ich Cookies l&ouml;schen?</p>
                                <p>Wie und ob Sie Cookies verwenden wollen, entscheiden Sie selbst. Unabh&auml;ngig von welchem Service oder welcher Website die Cookies stammen, haben Sie immer die M&ouml;glichkeit Cookies zu l&ouml;schen, nur teilweise zuzulassen oder zu deaktivieren. Zum Beispiel k&ouml;nnen Sie Cookies von Drittanbietern blockieren, aber alle anderen Cookies zulassen.</p>
                                <p>Wenn Sie feststellen m&ouml;chten, welche Cookies in Ihrem Browser gespeichert wurden, wenn Sie Cookie-Einstellungen &auml;ndern oder l&ouml;schen wollen, k&ouml;nnen Sie dies in Ihren Browser-Einstellungen finden:</p>
                                <p><a href="https://support.google.com/chrome/answer/95647?tid=311253188">Chrome: Cookies in Chrome l&ouml;schen, aktivieren und verwalten</a></p>
                                <p><a href="https://support.apple.com/de-at/guide/safari/sfri11471/mac?tid=311253188">Safari: Verwalten von Cookies und Websitedaten mit Safari</a></p>
                                <p><a href="https://support.mozilla.org/de/kb/cookies-und-website-daten-in-firefox-loschen?tid=311253188">Firefox: Cookies l&ouml;schen, um Daten zu entfernen, die Websites auf Ihrem Computer abgelegt haben</a></p>
                                <p><a href="https://support.microsoft.com/de-at/help/17442/windows-internet-explorer-delete-manage-cookies?tid=311253188">Internet Explorer: L&ouml;schen und Verwalten von Cookies</a></p>
                                <p><a href="https://support.microsoft.com/de-at/help/4027947/windows-delete-cookies?tid=311253188">Microsoft Edge: L&ouml;schen und Verwalten von Cookies</a></p>
                                <p>Falls Sie grunds&auml;tzlich keine Cookies haben wollen, k&ouml;nnen Sie Ihren Browser so einrichten, dass er Sie immer informiert, wenn ein Cookie gesetzt werden soll. So k&ouml;nnen Sie bei jedem einzelnen Cookie entscheiden, ob Sie das Cookie erlauben oder nicht. Die Vorgangsweise ist je nach Browser verschieden. Am besten ist es Sie suchen die Anleitung in Google mit dem Suchbegriff &ldquo;Cookies l&ouml;schen Chrome&rdquo; oder &ldquo;Cookies deaktivieren Chrome&rdquo; im Falle eines Chrome Browsers oder tauschen das Wort &ldquo;Chrome&rdquo; gegen den Namen Ihres Browsers, z.B. Edge, Firefox, Safari aus.</p>
                                <h4>Wie sieht es mit meinem Datenschutz aus?</h4>
                                <p>Seit 2009 gibt es die sogenannten &bdquo;Cookie-Richtlinien&ldquo;. Darin ist festgehalten, dass das Speichern von Cookies eine Einwilligung von Ihnen verlangt. Innerhalb der EU-L&auml;nder gibt es allerdings noch sehr unterschiedliche Reaktionen auf diese Richtlinien. In Deutschland wurden die Cookie-Richtlinien nicht als nationales Recht umgesetzt. Stattdessen erfolgte die Umsetzung dieser Richtlinie weitgehend in &sect; 15 Abs.3 des Telemediengesetzes (TMG).</p>
                                <p>Wenn Sie mehr &uuml;ber Cookies wissen m&ouml;chten und technischen Dokumentationen nicht scheuen, empfehlen wir <a href="https://tools.ietf.org/html/rfc6265">https://tools.ietf.org/html/rfc6265</a>, dem Request for Comments der Internet Engineering Task Force (IETF) namens &ldquo;HTTP State Management Mechanism&rdquo;.</p>
                                <h4>Speicherung pers&ouml;nlicher Daten</h4>
                                <p>Pers&ouml;nliche Daten, die Sie uns auf dieser Website elektronisch &uuml;bermitteln, wie zum Beispiel Name, E-Mail-Adresse, Adresse oder andere pers&ouml;nlichen Angaben im Rahmen der &Uuml;bermittlung eines Formulars oder Kommentaren im Blog, werden von uns gemeinsam mit dem Zeitpunkt und der IP-Adresse nur zum jeweils angegebenen Zweck verwendet, sicher verwahrt und nicht an Dritte weitergegeben.</p>
                                <p>Wir nutzen Ihre pers&ouml;nlichen Daten somit nur f&uuml;r die Kommunikation mit jenen Besuchern, die Kontakt ausdr&uuml;cklich w&uuml;nschen und f&uuml;r die Abwicklung der auf dieser Webseite angebotenen Dienstleistungen und Produkte. Wir geben Ihre pers&ouml;nlichen Daten ohne Zustimmung nicht weiter, k&ouml;nnen jedoch nicht ausschlie&szlig;en, dass diese Daten beim Vorliegen von rechtswidrigem Verhalten eingesehen werden.</p>
                                <p>Wenn Sie uns pers&ouml;nliche Daten per E-Mail schicken &ndash; somit abseits dieser Webseite &ndash; k&ouml;nnen wir keine sichere &Uuml;bertragung und den Schutz Ihrer Daten garantieren. Wir empfehlen Ihnen, vertrauliche Daten niemals unverschl&uuml;sselt per E-Mail zu &uuml;bermitteln.</p>
                                <p>Die Rechtsgrundlage besteht nach<a href="https://eur-lex.europa.eu/legal-content/DE/TXT/HTML/?uri=CELEX:32016R0679&amp;from=DE&amp;tid=311253188"> Artikel 6&nbsp; Absatz 1 a DSGVO</a> (Rechtm&auml;&szlig;igkeit der Verarbeitung) darin, dass Sie uns die Einwilligung zur Verarbeitung der von Ihnen eingegebenen Daten geben. Sie k&ouml;nnen diesen Einwilligung jederzeit widerrufen &ndash; eine formlose E-Mail reicht aus, Sie finden unsere Kontaktdaten im Impressum.</p>
                                <h4>Auswertung des Besucherverhaltens</h4>
                                <p>In der folgenden Datenschutzerkl&auml;rung informieren wir Sie dar&uuml;ber, ob und wie wir Daten Ihres Besuchs dieser Website auswerten. Die Auswertung der gesammelten Daten erfolgt in der Regel anonym und wir k&ouml;nnen von Ihrem Verhalten auf dieser Website nicht auf Ihre Person schlie&szlig;en.</p>
                                <p>Mehr &uuml;ber M&ouml;glichkeiten dieser Auswertung der Besuchsdaten zu widersprechen erfahren Sie in der folgenden Datenschutzerkl&auml;rung.</p>
                                <h3>TLS-Verschl&uuml;sselung mit https</h3>
                                <p>Wir verwenden https um Daten abh&ouml;rsicher im Internet zu &uuml;bertragen (Datenschutz durch Technikgestaltung<a href="https://eur-lex.europa.eu/legal-content/DE/TXT/HTML/?uri=CELEX:32016R0679&amp;from=DE&amp;tid=311253188"> Artikel 25 Absatz 1 DSGVO</a>). Durch den Einsatz von TLS (Transport Layer Security), einem Verschl&uuml;sselungsprotokoll zur sicheren Daten&uuml;bertragung im Internet k&ouml;nnen wir den Schutz vertraulicher Daten sicherstellen. Sie erkennen die Benutzung dieser Absicherung der Daten&uuml;bertragung am kleinen Schlo&szlig;symbol links oben im Browser und der Verwendung des Schemas https (anstatt http) als Teil unserer Internetadresse.</p>
                                <p>&nbsp;</p>
                                <h3>Google Analytics Datenschutzerkl&auml;rung</h3>
                                <p>Wir verwenden auf unserer Website das Analyse-Tracking Tool Google Analytics (GA) des amerikanischen Unternehmens Google Inc. F&uuml;r den europ&auml;ischen Raum ist das Unternehmen Google Ireland Limited (Gordon House, Barrow Street Dublin 4, Irland) f&uuml;r alle Google-Dienste verantwortlich. Google Analytics sammelt Daten &uuml;ber Ihre Handlungen auf unserer Website. Wenn Sie beispielsweise einen Link anklicken, wird diese Aktion in einem Cookie gespeichert und an Google Analytics versandt. Mithilfe der Berichte, die wir von Google Analytics erhalten, k&ouml;nnen wir unsere Website und unser Service besser an Ihre W&uuml;nsche anpassen. Im Folgenden gehen wir n&auml;her auf das Tracking Tool ein und informieren Sie vor allem dar&uuml;ber, welche Daten gespeichert werden und wie Sie das verhindern k&ouml;nnen.</p>
                                <h4>Was ist Google Analytics?</h4>
                                <p>Google Analytics ist ein Trackingtool, das der Datenverkehrsanalyse unserer Website dient. Damit Google Analytics funktioniert, wird ein Tracking-Code in den Code unserer Website eingebaut. Wenn Sie unsere Website besuchen, zeichnet dieser Code verschiedene Handlungen auf, die Sie auf unserer Website ausf&uuml;hren. Sobald Sie unsere Website verlassen, werden diese Daten an die Google-Analytics-Server gesendet und dort gespeichert.</p>
                                <p>Google verarbeitet die Daten und wir bekommen Berichte &uuml;ber Ihr Userverhalten. Dabei kann es sich unter anderem um folgende Berichte handeln:</p>
                                <ul>
                                <li>Zielgruppenberichte: &Uuml;ber Zielgruppenberichte lernen wir unsere User besser kennen und wissen genauer, wer sich f&uuml;r unser Service interessiert.</li>
                                <li>Anzeigeberichte: Durch Anzeigeberichte k&ouml;nnen wir unsere Onlinewerbung leichter analysieren und verbessern.</li>
                                <li>Akquisitionsberichte: Akquisitionsberichte geben uns hilfreiche Informationen dar&uuml;ber, wie wir mehr Menschen f&uuml;r unser Service begeistern k&ouml;nnen.</li>
                                <li>Verhaltensberichte: Hier erfahren wir, wie Sie mit unserer Website interagieren. Wir k&ouml;nnen nachvollziehen welchen Weg Sie auf unserer Seite zur&uuml;cklegen und welche Links Sie anklicken.</li>
                                <li>Conversionsberichte: Conversion nennt man einen Vorgang, bei dem Sie aufgrund einer Marketing-Botschaft eine gew&uuml;nschte Handlung ausf&uuml;hren. Zum Beispiel, wenn Sie von einem reinen Websitebesucher zu einem K&auml;ufer oder Newsletter-Abonnent werden. Mithilfe dieser Berichte erfahren wir mehr dar&uuml;ber, wie unsere Marketing-Ma&szlig;nahmen bei Ihnen ankommen. So wollen wir unsere Conversionrate steigern.</li>
                                <li>Echtzeitberichte: Hier erfahren wir immer sofort, was gerade auf unserer Website passiert. Zum Beispiel sehen wir wie viele User gerade diesen Text lesen.</li>
                                </ul>
                                <h4>Warum verwenden wir Google Analytics auf unserer Webseite?</h4>
                                <p>Unser Ziel mit dieser Website ist klar: Wir wollen Ihnen das bestm&ouml;gliche Service bieten. Die Statistiken und Daten von Google Analytics helfen uns dieses Ziel zu erreichen.</p>
                                <p>Die statistisch ausgewerteten Daten zeigen uns ein klares Bild von den St&auml;rken und Schw&auml;chen unserer Website. Einerseits k&ouml;nnen wir unsere Seite so optimieren, dass sie von interessierten Menschen auf Google leichter gefunden wird. Andererseits helfen uns die Daten, Sie als Besucher besser zu verstehen. Wir wissen somit sehr genau, was wir an unserer Website verbessern m&uuml;ssen, um Ihnen das bestm&ouml;gliche Service zu bieten. Die Daten dienen uns auch, unsere Werbe- und Marketing-Ma&szlig;nahmen individueller und kosteng&uuml;nstiger durchzuf&uuml;hren. Schlie&szlig;lich macht es nur Sinn, unsere Produkte und Dienstleistungen Menschen zu zeigen, die sich daf&uuml;r interessieren.</p>
                                <h4>Welche Daten werden von Google Analytics gespeichert?</h4>
                                <p>Google Analytics erstellt mithilfe eines Tracking-Codes eine zuf&auml;llige, eindeutige ID, die mit Ihrem Browser-Cookie verbunden ist. So erkennt Sie Google Analytics als neuen User. Wenn Sie das n&auml;chste Mal unsere Seite besuchen, werden Sie als &bdquo;wiederkehrender&ldquo; User erkannt. Alle gesammelten Daten werden gemeinsam mit dieser User-ID gespeichert. So ist es &uuml;berhaupt erst m&ouml;glich pseudonyme Userprofile auszuwerten.</p>
                                <p>Durch Kennzeichnungen wie Cookies und App-Instanz-IDs werden Ihre Interaktionen auf unserer Website gemessen. Interaktionen sind alle Arten von Handlungen, die Sie auf unserer Website ausf&uuml;hren. Wenn Sie auch andere Google-Systeme (wie z.B. ein Google-Konto) n&uuml;tzen, k&ouml;nnen &uuml;ber Google Analytics generierte Daten mit Drittanbieter-Cookies verkn&uuml;pft werden. Google gibt keine Google Analytics-Daten weiter, au&szlig;er wir als Websitebetreiber genehmigen das. Zu Ausnahmen kann es kommen, wenn es gesetzlich erforderlich ist.</p>
                                <p>Folgende Cookies werden von Google Analytics verwendet:</p>
                                <p><strong>Name:</strong> _ga</p>
                                <p><strong>Wert: </strong>2.1326744211.152311253188-5</p>
                                <p><strong>Verwendungszweck:</strong> Standardm&auml;&szlig;ig verwendet analytics.js das Cookie _ga, um die User-ID zu speichern. Grunds&auml;tzlich dient es zur Unterscheidung der Webseitenbesucher.</p>
                                <p><strong>Ablaufdatum:</strong> nach 2 Jahren</p>
                                <p><strong>Name:</strong> _gid</p>
                                <p><strong>Wert: </strong>2.1687193234.152311253188-1</p>
                                <p><strong>Verwendungszweck:</strong> Das Cookie dient auch zur Unterscheidung der Webseitenbesucher.</p>
                                <p><strong>Ablaufdatum:</strong> nach 24 Stunden</p>
                                <p><strong>Name:</strong> _gat_gtag_UA_&lt;property-id&gt;</p>
                                <p><strong>Wert:</strong> 1</p>
                                <p><strong>Verwendungszweck:</strong> Wird zum Senken der Anforderungsrate verwendet. Wenn Google Analytics &uuml;ber den Google Tag Manager bereitgestellt wird, erh&auml;lt dieser Cookie den Namen _dc_gtm_ &lt;property-id&gt;.</p>
                                <p><strong>Ablaufdatum: </strong>nach 1 Minute</p>
                                <p><strong>Name:</strong> AMP_TOKEN</p>
                                <p><strong>Wert:</strong> keine Angaben</p>
                                <p><strong>Verwendungszweck:</strong> Das Cookie hat einen Token, mit dem eine User ID vom AMP-Client-ID-Dienst abgerufen werden kann. Andere m&ouml;gliche Werte weisen auf eine Abmeldung, eine Anfrage oder einen Fehler hin.</p>
                                <p><strong>Ablaufdatum:</strong> nach 30 Sekunden bis zu einem Jahr</p>
                                <p><strong>Name:</strong> __utma</p>
                                <p><strong>Wert: </strong>1564498958.1564498958.1564498958.1</p>
                                <p><strong>Verwendungszweck:</strong> Mit diesem Cookie kann man Ihr Verhalten auf der Website verfolgen und die Leistung messen. Das Cookie wird jedes Mal aktualisiert, wenn Informationen an Google Analytics gesendet werden.</p>
                                <p><strong>Ablaufdatum:</strong> nach 2 Jahren</p>
                                <p><strong>Name:</strong> __utmt</p>
                                <p><strong>Wert:</strong> 1</p>
                                <p><strong>Verwendungszweck:</strong> Das Cookie wird wie _gat_gtag_UA_&lt;property-id&gt; zum Drosseln der Anforderungsrate verwendet.</p>
                                <p><strong>Ablaufdatum:</strong> nach 10 Minuten</p>
                                <p><strong>Name:</strong> __utmb</p>
                                <p><strong>Wert: </strong>3.10.1564498958</p>
                                <p><strong>Verwendungszweck:</strong> Dieses Cookie wird verwendet, um neue Sitzungen zu bestimmen. Es wird jedes Mal aktualisiert, wenn neue Daten bzw. Infos an Google Analytics gesendet werden.</p>
                                <p><strong>Ablaufdatum:</strong> nach 30 Minuten</p>
                                <p><strong>Name:</strong> __utmc</p>
                                <p><strong>Wert:</strong> 167421564</p>
                                <p><strong>Verwendungszweck:</strong> Dieses Cookie wird verwendet, um neue Sitzungen f&uuml;r wiederkehrende Besucher festzulegen. Dabei handelt es sich um ein Session-Cookie, und es wird nur solange gespeichert, bis Sie den Browser wieder schlie&szlig;en.</p>
                                <p><strong>Ablaufdatum:</strong> Nach Schlie&szlig;ung des Browsers</p>
                                <p><strong>Name:</strong> __utmz</p>
                                <p><strong>Wert:</strong> m|utmccn=(referral)|utmcmd=referral|utmcct=/</p>
                                <p><strong>Verwendungszweck:</strong> Das Cookie wird verwendet, um die Quelle des Besucheraufkommens auf unserer Website zu identifizieren. Das hei&szlig;t, das Cookie speichert, von wo Sie auf unsere Website gekommen sind. Das kann eine andere Seite bzw. eine Werbeschaltung gewesen sein.</p>
                                <p><strong>Ablaufdatum:</strong> nach 6 Monaten</p>
                                <p><strong>Name:</strong> __utmv</p>
                                <p><strong>Wert:</strong> keine Angabe</p>
                                <p><strong>Verwendungszweck:</strong> Das Cookie wird verwendet, um benutzerdefinierte Userdaten zu speichern. Es wird immer aktualisiert, wenn Informationen an Google Analytics gesendet werden.</p>
                                <p><strong>Ablaufdatum:</strong> nach 2 Jahren</p>
                                <p><strong>Anmerkung:</strong> Diese Aufz&auml;hlung kann keinen Anspruch auf Vollst&auml;ndigkeit erheben, da Google die Wahl seiner Cookies immer wieder ver&auml;ndert.</p>
                                <p>Hier zeigen wir Ihnen einen &Uuml;berblick &uuml;ber die wichtigsten Daten, die mit Google Analytics erhoben werden:</p>
                                <p><strong>Heatmaps:</strong> Google legt sogenannte Heatmaps an. &Uuml;ber Heatmaps sieht man genau jene Bereiche, die Sie anklicken. So bekommen wir Informationen, wo Sie auf unserer Seite &bdquo;unterwegs&ldquo; sind.</p>
                                <p><strong>Sitzungsdauer:</strong> Als Sitzungsdauer bezeichnet Google die Zeit, die Sie auf unserer Seite verbringen, ohne die Seite zu verlassen. Wenn Sie 20 Minuten inaktiv waren, endet die Sitzung automatisch.</p>
                                <p><strong>Absprungrate</strong> (engl. Bouncerate): Von einem Absprung ist die Rede, wenn Sie auf unserer Website nur eine Seite ansehen und dann unsere Website wieder verlassen.</p>
                                <p><strong>Kontoerstellung:</strong> Wenn Sie auf unserer Website ein Konto erstellen bzw. eine Bestellung machen, erhebt Google Analytics diese Daten.</p>
                                <p><strong>IP-Adresse:</strong> Die IP-Adresse wird nur in gek&uuml;rzter Form dargestellt, damit keine eindeutige Zuordnung m&ouml;glich ist.</p>
                                <p><strong>Standort:</strong> &Uuml;ber die IP-Adresse kann das Land und Ihr ungef&auml;hrer Standort bestimmt werden. Diesen Vorgang bezeichnet man auch als IP- Standortbestimmung.</p>
                                <p><strong>Technische Informationen:</strong> Zu den technischen Informationen z&auml;hlen unter anderem Ihr Browsertyp, Ihr Internetanbieter oder Ihre Bildschirmaufl&ouml;sung.</p>
                                <p><strong>Herkunftsquelle:</strong> Google Analytics beziehungsweise uns, interessiert nat&uuml;rlich auch &uuml;ber welche Website oder welche Werbung Sie auf unsere Seite gekommen sind.</p>
                                <p>Weitere Daten sind Kontaktdaten, etwaige Bewertungen, das Abspielen von Medien (z.B., wenn Sie ein Video &uuml;ber unsere Seite abspielen), das Teilen von Inhalten &uuml;ber Social Media oder das Hinzuf&uuml;gen zu Ihren Favoriten. Die Aufz&auml;hlung hat keinen Vollst&auml;ndigkeitsanspruch und dient nur zu einer allgemeinen Orientierung der Datenspeicherung durch Google Analytics.</p>
                                <h4><strong>Wie lange und wo werden die Daten gespeichert?</strong></h4>
                                <p>Google hat Ihre Server auf der ganzen Welt verteilt. Die meisten Server befinden sich in Amerika und folglich werden Ihre Daten meist auf amerikanischen Servern gespeichert. Hier k&ouml;nnen Sie genau nachlesen wo sich die Google-Rechenzentren befinden:<a href="https://www.google.com/about/datacenters/inside/locations/?hl=de"> https://www.google.com/about/datacenters/inside/locations/?hl=de</a></p>
                                <p>Ihre Daten werden auf verschiedenen physischen Datentr&auml;gern verteilt. Das hat den Vorteil, dass die Daten schneller abrufbar sind und vor Manipulation besser gesch&uuml;tzt sind. In jedem Google-Rechenzentrum gibt es entsprechende Notfallprogramme f&uuml;r Ihre Daten. Wenn beispielsweise die Hardware bei Google ausf&auml;llt oder Naturkatastrophen Server lahmlegen, bleibt das Risiko einer Dienstunterbrechung bei Google dennoch gering.</p>
                                <p>Standardisiert ist bei Google Analytics eine Aufbewahrungsdauer Ihrer Userdaten von 26 Monaten eingestellt. Dann werden Ihre Userdaten gel&ouml;scht. Allerdings haben wir die M&ouml;glichkeit, die Aufbewahrungsdauer von Nutzdaten selbst zu w&auml;hlen. Daf&uuml;r stehen uns f&uuml;nf Varianten zur Verf&uuml;gung:</p>
                                <ul>
                                <li>L&ouml;schung nach 14 Monaten</li>
                                <li>L&ouml;schung nach 26 Monaten</li>
                                <li>L&ouml;schung nach 38 Monaten</li>
                                <li>L&ouml;schung nach 50 Monaten</li>
                                <li>Keine automatische L&ouml;schung</li>
                                </ul>
                                <p>Wenn der festgelegte Zeitraum abgelaufen ist, werden einmal im Monat die Daten gel&ouml;scht. Diese Aufbewahrungsdauer gilt f&uuml;r Ihre Daten, die mit Cookies, Usererkennung und Werbe-IDs (z.B. Cookies der DoubleClick-Domain) verkn&uuml;pft sind. Berichtergebnisse basieren auf aggregierten Daten und werden unabh&auml;ngig von Nutzerdaten gespeichert. Aggregierte Daten sind eine Zusammenschmelzung von Einzeldaten zu einer gr&ouml;&szlig;eren Einheit.</p>
                                <h4>Wie kann ich meine Daten l&ouml;schen bzw. die Datenspeicherung verhindern?</h4>
                                <p>Nach dem Datenschutzrecht der Europ&auml;ischen Union haben Sie das Recht, Auskunft &uuml;ber Ihre Daten zu erhalten, sie zu aktualisieren, zu l&ouml;schen oder einzuschr&auml;nken. Mithilfe des Browser-Add-ons zur Deaktivierung von Google Analytics-JavaScript (ga.js, analytics.js, dc.js) verhindern Sie, dass Google Analytics Ihre Daten verwendet. Das Browser-Add-on k&ouml;nnen Sie unter<a href="https://tools.google.com/dlpage/gaoptout?hl=de"> https://tools.google.com/dlpage/gaoptout?hl=de</a> runterladen und installieren. Beachten Sie bitte, dass durch dieses Add-on nur die Datenerhebung durch Google Analytics deaktiviert wird.</p>
                                <p>Falls Sie grunds&auml;tzlich Cookies (unabh&auml;ngig von Google Analytics) deaktivieren, l&ouml;schen oder verwalten wollen, gibt es f&uuml;r jeden Browser eine eigene Anleitung:</p>
                                <p><a href="https://support.google.com/chrome/answer/95647?tid=311253188">Chrome: Cookies in Chrome l&ouml;schen, aktivieren und verwalten</a></p>
                                <p><a href="https://support.apple.com/de-at/guide/safari/sfri11471/mac?tid=311253188">Safari: Verwalten von Cookies und Websitedaten mit Safari</a></p>
                                <p><a href="https://support.mozilla.org/de/kb/cookies-und-website-daten-in-firefox-loschen?tid=311253188">Firefox: Cookies l&ouml;schen, um Daten zu entfernen, die Websites auf Ihrem Computer abgelegt haben</a></p>
                                <p><a href="https://support.microsoft.com/de-at/help/17442/windows-internet-explorer-delete-manage-cookies?tid=311253188">Internet Explorer: L&ouml;schen und Verwalten von Cookies</a></p>
                                <p><a href="https://support.microsoft.com/de-at/help/4027947/windows-delete-cookies?tid=311253188">Microsoft Edge: L&ouml;schen und Verwalten von Cookies</a></p>
                                <p>Google Analytics ist aktiver Teilnehmer beim EU-U.S. Privacy Shield Framework, wodurch der korrekte und sichere Datentransfer pers&ouml;nlicher Daten geregelt wird. Mehr Informationen dazu finden Sie auf<a href="https://www.privacyshield.gov/participant?id=a2zt000000001L5AAI"> https://www.privacyshield.gov/participant?id=a2zt000000001L5AAI&amp;tid=311253188</a>. Wir hoffen wir konnten Ihnen die wichtigsten Informationen rund um die Datenverarbeitung von Google Analytics n&auml;herbringen. Wenn Sie mehr &uuml;ber den Tracking-Dienst erfahren wollen, empfehlen wir diese beiden Links:<a href="http://www.google.com/analytics/terms/de.html"> http://www.google.com/analytics/terms/de.html</a> und<a href="https://support.google.com/analytics/answer/6004245?hl=de"> https://support.google.com/analytics/answer/6004245?hl=de</a>.</p>
                                <h2>Google Analytics IP-Anonymisierung</h2>
                                <p>Wir haben auf dieser Webseite die IP-Adressen-Anonymisierung von Google Analytics implementiert. Diese Funktion wurde von Google entwickelt, damit diese Webseite die geltenden Datenschutzbestimmungen und Empfehlungen der lokalen Datenschutzbeh&ouml;rden einhalten kann, wenn diese eine Speicherung der vollst&auml;ndigen IP-Adresse untersagen. Die Anonymisierung bzw. Maskierung der IP findet statt, sobald die IP-Adressen im Google Analytics-Datenerfassungsnetzwerk eintreffen und bevor eine Speicherung oder Verarbeitung der Daten stattfindet.</p>
                                <p>Mehr Informationen zur IP-Anonymisierung finden Sie auf <a href="https://support.google.com/analytics/answer/2763052?hl=de">https://support.google.com/analytics/answer/2763052?hl=de</a>.</p>
                                <h2>Google Analytics Berichte zu demografischen Merkmalen und Interessen</h2>
                                <p>Wir haben in Google Analytics die Funktionen f&uuml;r Werbeberichte eingeschaltet. Die Berichte zu demografischen Merkmalen und Interessen enthalten Angaben zu Alter, Geschlecht und Interessen. Damit k&ouml;nnen wir uns &ndash; ohne diese Daten einzelnen Personen zuordnen zu k&ouml;nnen &ndash; ein besseres Bild von unseren Nutzern machen. Mehr &uuml;ber die Werbefunktionen erfahren Sie<a href="https://support.google.com/analytics/answer/3450482?hl=de_AT&amp;utm_id=ad"> auf https://support.google.com/analytics/answer/3450482?hl=de_AT&amp;utm_id=ad</a>.</p>
                                <p>Sie k&ouml;nnen die Nutzung der Aktivit&auml;ten und Informationen Ihres Google Kontos unter &ldquo;Einstellungen f&uuml;r Werbung&rdquo; auf<a href="https://adssettings.google.com/authenticated"> https://adssettings.google.com/authenticated</a> per Checkbox beenden.</p>
                                <h2>Google Analytics Zusatz zur Datenverarbeitung</h2>
                                <p>Wir haben mit Google einen Direktkundenvertrag zur Verwendung von Google Analytics abgeschlossen, indem wir den &ldquo;Zusatz zur Datenverarbeitung&rdquo; in Google Analytics akzeptiert haben.</p>
                                <p>Mehr &uuml;ber den Zusatz zur Datenverarbeitung f&uuml;r Google Analytics finden Sie hier:<a href="https://support.google.com/analytics/answer/3379636?hl=de&amp;utm_id=ad"> https://support.google.com/analytics/answer/3379636?hl=de&amp;utm_id=ad</a></p>
                                <h2>Facebook-Pixel Datenschutzerkl&auml;rung</h2>
                                <p>Wir verwenden auf unserer Webseite das Facebook-Pixel von Facebook. Daf&uuml;r haben wir einen Code auf unserer Webseite implementiert. Der Facebook-Pixel ist ein Ausschnitt aus JavaScript-Code, der eine Ansammlung von Funktionen l&auml;dt, mit denen Facebook Ihre Userhandlungen verfolgen kann, sofern Sie &uuml;ber Facebook-Ads auf unsere Webseite gekommen sind. Wenn Sie beispielsweise ein Produkt auf unserer Webseite erwerben, wird das Facebook-Pixel ausgel&ouml;st und speichert Ihre Handlungen auf unserer Webseite in einem oder mehreren Cookies. Diese Cookies erm&ouml;glichen es Facebook Ihre Userdaten (Kundendaten wie IP-Adresse, User-ID) mit den Daten Ihres Facebook-Kontos abzugleichen. Dann l&ouml;scht Facebook diese Daten wieder. Die erhobenen Daten sind f&uuml;r uns anonym und nicht einsehbar und werden nur im Rahmen von Werbeanzeigenschaltungen nutzbar. Wenn Sie selbst Facebook-User sind und angemeldet sind, wird der Besuch unserer Webseite automatisch Ihrem Facebook-Benutzerkonto zugeordnet.</p>
                                <p>Wir wollen unsere Dienstleistungen bzw. Produkte nur jenen Menschen zeigen, die sich auch wirklich daf&uuml;r interessieren. Mithilfe von Facebook-Pixel k&ouml;nnen unsere Werbema&szlig;nahmen besser auf Ihre W&uuml;nsche und Interessen abgestimmt werden. So bekommen Facebook-User (sofern sie personalisierte Werbung erlaubt haben) passende Werbung zu sehen. Weiters verwendet Facebook die erhobenen Daten zu Analysezwecken und eigenen Werbeanzeigen.</p>
                                <p>Im Folgenden zeigen wir Ihnen jene Cookies, die durch das Einbinden von Facebook-Pixel auf einer Testseite gesetzt wurden. Bitte beachten Sie, dass dies nur Beispiel-Cookies sind. Je nach Interaktion auf unserer Webseite werden unterschiedliche Cookies gesetzt.</p>
                                <p><strong>Name:</strong> _fbp</p>
                                <p><strong>Wert:</strong> fb.1.1568287647279.257405483-6311253188-7</p>
                                <p><strong>Verwendungszweck:</strong> Dieses Cookie verwendet Facebook, um Werbeprodukte anzuzeigen.</p>
                                <p><strong>Ablaufdatum:</strong> nach 3 Monaten</p>
                                <p><strong>Name:</strong> fr</p>
                                <p><strong>Wert:</strong> 0aPf312HOS5Pboo2r..Bdeiuf&hellip;1.0.Bdeiuf.</p>
                                <p><strong>Verwendungszweck:</strong> Dieses Cookie wird verwendet, damit Facebook-Pixel auch ordentlich funktioniert.</p>
                                <p><strong>Ablaufdatum:</strong> nach 3 Monaten</p>
                                <p><strong>Name:</strong> comment_author_50ae8267e2bdf1253ec1a5769f48e062311253188-3</p>
                                <p><strong>Wert:</strong> Name des Autors</p>
                                <p><strong>Verwendungszweck:</strong> Dieses Cookie speichert den Text und den Namen eines Users, der beispielsweise einen Kommentar hinterl&auml;sst.</p>
                                <p><strong>Ablaufdatum:</strong> nach 12 Monaten</p>
                                <p><strong>Name:</strong> comment_author_url_50ae8267e2bdf1253ec1a5769f48e062</p>
                                <p><strong>Wert:</strong> https%3A%2F%2Fwww.testseite&hellip;%2F (URL des Autors)</p>
                                <p><strong>Verwendungszweck:</strong> Dieses Cookie speichert die URL der Website, die der User in einem Textfeld auf unserer Webseite eingibt.</p>
                                <p><strong>Ablaufdatum:</strong> nach 12 Monaten</p>
                                <p><strong>Name:</strong> comment_author_email_50ae8267e2bdf1253ec1a5769f48e062</p>
                                <p><strong>Wert:</strong> E-Mail-Adresse des Autors</p>
                                <p><strong>Verwendungszweck:</strong> Dieses Cookie speichert die E-Mail-Adresse des Users, sofern er sie auf der Website bekannt gegeben hat.</p>
                                <p><strong>Ablaufdatum:</strong> nach 12 Monaten</p>
                                <p><strong>Anmerkung: </strong>Die oben genannten Cookies beziehen sich auf ein individuelles Userverhalten. Speziell bei der Verwendung von Cookies sind Ver&auml;nderungen bei Facebook nie auszuschlie&szlig;en.</p>
                                <p>Sofern Sie bei Facebook angemeldet sind, k&ouml;nnen Sie Ihre Einstellungen f&uuml;r Werbeanzeigen unter<a href="https://www.facebook.com/ads/preferences/?entry_product=ad_settings_screen"> https://www.facebook.com/ads/preferences/?entry_product=ad_settings_screen</a> selbst ver&auml;ndern. Falls Sie kein Facebook-User sind, k&ouml;nnen Sie auf<a href="http://www.youronlinechoices.com/de/praferenzmanagement/?tid=311253188"> http://www.youronlinechoices.com/de/praferenzmanagement/</a> grunds&auml;tzlich Ihre nutzungsbasierte Online-Werbung verwalten. Dort haben Sie die M&ouml;glichkeit, Anbieter zu deaktivieren bzw. zu aktivieren.</p>
                                <p>Wenn Sie mehr &uuml;ber den Datenschutz von Facebook erfahren wollen, empfehlen wir Ihnen die eigenen Datenrichtlinien des Unternehmens auf<a href="https://www.facebook.com/policy.php"> https://www.facebook.com/policy.php</a>.</p>
                                <h2>Google Tag Manager Datenschutzerkl&auml;rung</h2>
                                <p>F&uuml;r unsere Website verwenden wir den Google Tag Manager des Unternehmens Google Inc. F&uuml;r den europ&auml;ischen Raum ist das Unternehmen Google Ireland Limited (Gordon House, Barrow Street Dublin 4, Irland) f&uuml;r alle Google-Dienste verantwortlich. Dieser Tag Manager ist eines von vielen hilfreichen Marketing-Produkten von Google. &Uuml;ber den Google Tag Manager k&ouml;nnen wir Code-Abschnitte von diversen Trackingtools, die wir auf unserer Webseite verwenden, zentral einbauen und verwalten.</p>
                                <p>In dieser Datenschutzerkl&auml;rung wollen wir Ihnen genauer erkl&auml;ren was der Google Tag Manager macht, warum wir ihn verwenden und in welcher Form Daten verarbeitet werden.</p>
                                <h3>Was ist der Google Tag Manager?</h3>
                                <p>Der Google Tag Manager ist ein Organisationstool, mit dem wir Webseiten-Tags zentral und &uuml;ber eine Benutzeroberfl&auml;che einbinden und verwalten k&ouml;nnen. Als Tags bezeichnet man kleine Code-Abschnitte, die beispielsweise Ihre Aktivit&auml;ten auf unserer Webseite aufzeichnen (tracken). Daf&uuml;r werden JavaScript-Code-Abschnitte in den Quelltext unserer Seite eingesetzt. Die Tags stammen oft von google-internen Produkten wie Google Ads oder Google Analytics, aber auch Tags von anderen Unternehmen k&ouml;nnen &uuml;ber den Manager eingebunden und verwaltet werden. Solche Tags &uuml;bernehmen unterschiedliche Aufgaben. Sie k&ouml;nnen Browserdaten sammeln, Marketingtools mit Daten f&uuml;ttern, Buttons einbinden, Cookies setzen und auch Nutzer &uuml;ber mehrere Webseiten hinweg verfolgen.</p>
                                <h3>Warum verwenden wir den Google Tag Manager f&uuml;r unserer Webseite?</h3>
                                <p>Wie sagt man so sch&ouml;n: Organisation ist die halbe Miete! Und das betrifft nat&uuml;rlich auch die Pflege unserer Webseite. Um unsere Webseite f&uuml;r Sie und alle Menschen, die sich f&uuml;r unsere Produkte und Dienstleistungen interessieren, so gut wie m&ouml;glich zu gestalten, brauchen wir diverse Trackingtools wie beispielsweise Google Analytics. Die erhobenen Daten dieser Tools zeigen uns, was Sie am meisten interessiert, wo wir unsere Leistungen verbessern k&ouml;nnen und welchen Menschen wir unsere Angebote noch zeigen sollten. Und damit dieses Tracking funktioniert, m&uuml;ssen wir entsprechende JavaScript-Codes in unsere Webseite einbinden. Grunds&auml;tzlich k&ouml;nnten wir jeden Code-Abschnitt der einzelnen Tracking-Tools separat in unseren Quelltext einbauen. Das erfordert allerdings relativ viel Zeit und man verliert leicht den &Uuml;berblick. Darum n&uuml;tzen wir den Google Tag Manager. Wir k&ouml;nnen die n&ouml;tigen Skripte einfach einbauen und von einem Ort aus verwalten. Zudem bietet der Google Tag Manager eine leicht zu bedienende Benutzeroberfl&auml;che und man ben&ouml;tigt keine Programmierkenntnisse. So schaffen wir es, Ordnung in unserem Tag-Dschungel zu halten.</p>
                                <h3>Welche Daten werden vom Google Tag Manager gespeichert?</h3>
                                <p>Der Tag Manager selbst ist eine Domain, die keine Cookies setzt und keine Daten speichert. Er fungiert als blo&szlig;er &bdquo;Verwalter&ldquo; der implementierten Tags. Die Daten erfassen die einzelnen Tags der unterschiedlichen Web-Analysetools. Die Daten werden im Google Tag Manager quasi zu den einzelnen Tracking-Tools durchgeschleust und nicht gespeichert.</p>
                                <p>Ganz anders sieht das allerdings mit den eingebundenen Tags der verschiedenen Web-Analysetools, wie zum Beispiel Google Analytics, aus. Je nach Analysetool werden meist mit Hilfe von Cookies verschiedene Daten &uuml;ber Ihr Webverhalten gesammelt, gespeichert und verarbeitet. Daf&uuml;r lesen Sie bitte unsere Datenschutztexte zu den einzelnen Analyse- und Trackingtools, die wir auf unserer Webseite verwenden.</p>
                                <p>In den Kontoeinstellungen des Tag Managers haben wir Google erlaubt, dass Google anonymisierte Daten von uns erh&auml;lt. Dabei handelt es sich aber nur um die Verwendung und Nutzung unseres Tag Managers und nicht um Ihre Daten, die &uuml;ber die Code-Abschnitte gespeichert werden. Wir erm&ouml;glichen Google und anderen, ausgew&auml;hlte Daten in anonymisierter Form zu erhalten. Wir stimmen somit der anonymen Weitergabe unseren Website-Daten zu. Welche zusammengefassten und anonymen Daten genau weitergeleitet werden, konnten wir &ndash; trotz langer Recherche &ndash; nicht in Erfahrung bringen. Auf jeden Fall l&ouml;scht Google dabei alle Infos, die unsere Webseite identifizieren k&ouml;nnten. Google fasst die Daten mit Hunderten anderen anonymen Webseiten-Daten zusammen und erstellt, im Rahmen von Benchmarking-Ma&szlig;nahmen, Usertrends. Bei Benchmarking werden eigene Ergebnisse mit jenen der Mitbewerber verglichen. Auf Basis der erhobenen Informationen k&ouml;nnen Prozesse optimiert werden.</p>
                                <h3>Wie lange und wo werden die Daten gespeichert?</h3>
                                <p>Wenn Google Daten speichert, dann werden diese Daten auf den eigenen Google-Servern gespeichert. Die Server sind auf der ganzen Welt verteilt. Die meisten befinden sich in Amerika. Unter<a href="https://www.google.com/about/datacenters/inside/locations/?hl=de"> https://www.google.com/about/datacenters/inside/locations/?hl=de</a> k&ouml;nnen Sie genau nachlesen, wo sich die Google-Server befinden.</p>
                                <p>Wie lange die einzelnen Tracking-Tools Daten von Ihnen speichern, entnehmen Sie unseren individuellen Datenschutztexten zu den einzelnen Tools.</p>
                                <h3>Wie kann ich meine Daten l&ouml;schen bzw. die Datenspeicherung verhindern?</h3>
                                <p>Der Google Tag Manager selbst setzt keine Cookies, sondern verwaltet Tags verschiedener Tracking-Webseiten. In unseren Datenschutztexten zu den einzelnen Tracking-Tools, finden Sie detaillierte Informationen wie Sie Ihre Daten l&ouml;schen bzw. verwalten k&ouml;nnen.</p>
                                <p>Google ist aktiver Teilnehmer beim EU-U.S. Privacy Shield Framework, wodurch der korrekte und sichere Datentransfer pers&ouml;nlicher Daten geregelt wird. Mehr Informationen dazu finden Sie auf<a href="https://www.privacyshield.gov/participant?id=a2zt000000001L5AAI"> https://www.privacyshield.gov/participant?id=a2zt000000001L5AAI&amp;tid=311253188</a>. Wenn Sie mehr &uuml;ber den Google Tag Manager erfahren wollen, empfehlen wir Ihnen die FAQs unter<a href="https://www.google.com/intl/de/tagmanager/faq.html"> https://www.google.com/intl/de/tagmanager/faq.html</a>.</p>',
                'meta_data' => 'Datenschutz',
                'language' => 'de',
                'version' => 'v1',
                'created_at' => now(),
                'updated_at' => now(),
            ],
            [
                'id' => 7,
                'title' => 'Politika privatnosti',
                'slug' => 'privacy-policy',
                'body' => '<h1><strong>Datenschutzerkl&auml;rung</strong></h1>
                                <h2>Begriffsbestimmung</h2>
                                <p>Nach Art. 4 Nr. 1 DSGVO sind personenbezogene Daten alle Informationen, die sich auf eine identifizierte oder identifizierbare nat&uuml;rliche Person beziehen; als identifizierbar wird eine nat&uuml;rliche Person angesehen, die direkt oder indirekt, insbesondere mittels Zuordnung zu einer Kennung wie einem Namen, zu einer Kennnummer, zu Standortdaten, zu einer Online-Kennung oder zu einem oder mehreren besonderen Merkmalen identifiziert werden kann, die Ausdruck der physischen, physiologischen, genetischen, psychischen, wirtschaftlichen, kulturellen oder sozialen Identit&auml;t dieser nat&uuml;rlichen Person sind.</p>
                                <p>Nach Art. 4 Nr. 2 DSGVO bezeichnet der Ausdruck &quot;Verarbeitung&quot; jeden mit oder ohne Hilfe automatisierter Verfahren ausgef&uuml;hrten Vorgang oder jede solche Vorgangsreihe im Zusammenhang mit personenbezogenen Daten wie das Erheben, das Erfassen, die Organisation, das Ordnen, die Speicherung, die Anpassung oder Ver&auml;nderung, das Auslesen, das Abfragen, die Verwendung, die Offenlegung durch &Uuml;bermittlung, Verbreitung oder eine andere Form der Bereitstellung, den Abgleich oder die Verkn&uuml;pfung, die Einschr&auml;nkung, das L&ouml;schen oder die Vernichtung;</p>
                                <p>Verantwortlicher</p>
                                <p>romic WebConsulting<br />
                                Berlinerstra&szlig;e 1b<br />
                                50259 Pulheim</p>
                                <p>&nbsp;</p>
                                <p>Gesch&auml;ftsf&uuml;hrer:<br />
                                Jurica Romic<br />
                                Email: jure@talkila.com</p>
                                <p>&nbsp;</p>
                                <h2>Arten von verarbeiteten Daten</h2>
                                <ul>
                                <li>Stamm-/Bestandsdaten (Name, Adresse, etc.)</li>
                                <li>Kontaktdaten (E-Mail, Telefonnummer, etc.).</li>
                                <li>Meta-/Kommunikationsdaten/Nutzungsdaten (IP-Adresse, Betriebssystem, etc.).</li>
                                <li>Sonstige, von Ihnen an uns &uuml;bermittelte personenbezogene Daten.</li>
                                </ul>
                                <p>&nbsp;</p>
                                <h3>Betroffenenrechte nach DSGVO</h3>
                                <p>Ihnen stehen laut den Bestimmungen der DSGVO grunds&auml;tzlich die folgende Rechte zu:</p>
                                <ul>
                                <li>Recht auf Berichtigung (Artikel 16 DSGVO)</li>
                                <li>Recht auf L&ouml;schung (&bdquo;Recht auf Vergessenwerden&ldquo;) (Artikel 17 DSGVO)</li>
                                <li>Recht auf Einschr&auml;nkung der Verarbeitung (Artikel 18 DSGVO)</li>
                                <li>Recht auf Benachrichtigung &ndash; Mitteilungspflicht im Zusammenhang mit der Berichtigung oder L&ouml;schung personenbezogener Daten oder der Einschr&auml;nkung der Verarbeitung (Artikel 19 DSGVO)</li>
                                <li>Recht auf Daten&uuml;bertragbarkeit (Artikel 20 DSGVO)</li>
                                <li>Widerspruchsrecht (Artikel 21 DSGVO)</li>
                                <li>Recht, nicht einer ausschlie&szlig;lich auf einer automatisierten Verarbeitung &mdash; einschlie&szlig;lich Profiling &mdash; beruhenden Entscheidung unterworfen zu werden (Artikel 22 DSGVO)</li>
                                </ul>
                                <p>Wenn Sie glauben, dass die Verarbeitung Ihrer Daten gegen das Datenschutzrecht verst&ouml;&szlig;t oder Ihre datenschutzrechtlichen Anspr&uuml;che sonst in einer Weise verletzt worden sind, k&ouml;nnen Sie sich an die<a href="https://www.bfdi.bund.de"> Bundesbeauftragte f&uuml;r den Datenschutz und die Informationsfreiheit (BfDI)</a> wenden.</p>
                                <h2><strong>&nbsp;</strong></h2>
                                <h3>Automatische Datenspeicherung</h3>
                                <p>Wenn Sie heutzutage Webseiten besuchen, werden gewisse Informationen automatisch erstellt und gespeichert, so auch auf dieser Webseite.</p>
                                <p>Wenn Sie unsere Webseite so wie jetzt gerade besuchen, speichert unser Webserver (Computer auf dem diese Webseite gespeichert ist) automatisch Daten wie</p>
                                <ul>
                                <li>die Adresse (URL) der aufgerufenen Webseite</li>
                                <li>Browser und Browserversion</li>
                                <li>das verwendete Betriebssystem</li>
                                <li>die Adresse (URL) der zuvor besuchten Seite (Referrer URL)</li>
                                <li>den Hostname und die IP-Adresse des Ger&auml;ts von welchem aus zugegriffen wird</li>
                                <li>Datum und Uhrzeit</li>
                                </ul>
                                <p>in Dateien (Webserver-Logfiles).</p>
                                <p>In der Regel werden Webserver-Logfiles zwei Wochen gespeichert und danach automatisch gel&ouml;scht. Wir geben diese Daten nicht weiter, k&ouml;nnen jedoch nicht ausschlie&szlig;en, dass diese Daten beim Vorliegen von rechtswidrigem Verhalten eingesehen werden.</p>
                                <p>&nbsp;</p>
                                <h2>Cookies</h2>
                                <p>Unsere Website verwendet HTTP-Cookies um nutzerspezifische Daten zu speichern.</p>
                                <p>Im Folgenden erkl&auml;ren wir, was Cookies sind und warum Sie genutzt werden, damit Sie die folgende Datenschutzerkl&auml;rung besser verstehen.</p>
                                <h3>Was genau sind Cookies?</h3>
                                <p>Immer wenn Sie durch das Internet surfen, verwenden Sie einen Browser. Bekannte Browser sind beispielsweise Chrome, Safari, Firefox, Internet Explorer und Microsoft Edge. Die meisten Webseiten speichern kleine Text-Dateien in Ihrem Browser. Diese Dateien nennt man Cookies.</p>
                                <p>Eines ist nicht von der Hand zu weisen: Cookies sind echt n&uuml;tzliche Helferlein. Fast alle Webseiten verwenden Cookies. Genauer gesprochen sind es HTTP-Cookies, da es auch noch andere Cookies f&uuml;r andere Anwendungsbereiche gibt. HTTP-Cookies sind kleine Dateien, die von unserer Website auf Ihrem Computer gespeichert werden. Diese Cookie-Dateien werden automatisch im Cookie-Ordner, quasi dem &ldquo;Hirn&rdquo; Ihres Browsers, untergebracht. Ein Cookie besteht aus einem Namen und einem Wert. Bei der Definition eines Cookies m&uuml;ssen zus&auml;tzlich ein oder mehrere Attribute angegeben werden.</p>
                                <p>Cookies speichern gewisse Nutzerdaten von Ihnen, wie beispielsweise Sprache oder pers&ouml;nliche Seiteneinstellungen. Wenn Sie unsere Seite wieder aufrufen, &uuml;bermittelt Ihr Browser die &bdquo;userbezogenen&ldquo; Informationen an unsere Seite zur&uuml;ck. Dank der Cookies wei&szlig; unsere Website, wer Sie sind und bietet Ihnen Ihre gewohnte Standardeinstellung. In einigen Browsern hat jedes Cookie eine eigene Datei, in anderen wie beispielsweise Firefox sind alle Cookies in einer einzigen Datei gespeichert.</p>
                                <p>Es gibt sowohl Erstanbieter Cookies als auch Drittanbieter-Cookies. Erstanbieter-Cookies werden direkt von unserer Seite erstellt, Drittanbieter-Cookies werden von Partner-Webseiten (z.B. Google Analytics) erstellt. Jedes Cookie ist individuell zu bewerten, da jedes Cookie andere Daten speichert. Auch die Ablaufzeit eines Cookies variiert von ein paar Minuten bis hin zu ein paar Jahren. Cookies sind keine Software-Programme und enthalten keine Viren, Trojaner oder andere &bdquo;Sch&auml;dlinge&ldquo;. Cookies k&ouml;nnen auch nicht auf Informationen Ihres PCs zugreifen.</p>
                                <p>So k&ouml;nnen zum Beispiel Cookie-Daten aussehen:</p>
                                <ul>
                                <li>&nbsp;Name: _ga</li>
                                <li>Ablaufzeit: 2 Jahre</li>
                                <li>Verwendung: Unterscheidung der Webseitenbesucher</li>
                                <li>Beispielhafter Wert: GA1.2.1326744211.152311253188</li>
                                </ul>
                                <p>Ein Browser sollte folgende Mindestgr&ouml;&szlig;en unterst&uuml;tzen:</p>
                                <ul>
                                <li>Ein Cookie soll mindestens 4096 Bytes enthalten k&ouml;nnen</li>
                                <li>Pro Domain sollen mindestens 50 Cookies gespeichert werden k&ouml;nnen</li>
                                <li>Insgesamt sollen mindestens 3000 Cookies gespeichert werden k&ouml;nnen</li>
                                </ul>
                                <h3>Welche Arten von Cookies gibt es?</h3>
                                <p>Die Frage welche Cookies wir im Speziellen verwenden, h&auml;ngt von den verwendeten Diensten ab und wird in der folgenden Abschnitten der Datenschutzerkl&auml;rung gekl&auml;rt. An dieser Stelle m&ouml;chten wir kurz auf die verschiedenen Arten von HTTP-Cookies eingehen.</p>
                                <p>Man kann 4 Arten von Cookies unterscheiden:</p>
                                <h4>Unbedingt notwendige Cookies</h4>
                                <p>Diese Cookies sind n&ouml;tig, um grundlegende Funktionen der Website sicherzustellen. Zum Beispiel braucht es diese Cookies, wenn ein User ein Produkt in den Warenkorb legt, dann auf anderen Seiten weitersurft und sp&auml;ter erst zur Kasse geht. Durch diese Cookies wird der Warenkorb nicht gel&ouml;scht, selbst wenn der User sein Browserfenster schlie&szlig;t.</p>
                                <h4>Funktionelle Cookies</h4>
                                <p>Diese Cookies sammeln Infos &uuml;ber das Userverhalten und ob der User etwaige Fehlermeldungen bekommt. Zudem werden mithilfe dieser Cookies auch die Ladezeit und das Verhalten der Website bei verschiedenen Browsern gemessen.</p>
                                <h4>Zielorientierte Cookies</h4>
                                <p>Diese Cookies sorgen f&uuml;r eine bessere Nutzerfreundlichkeit. Beispielsweise werden eingegebene Standorte, Schriftgr&ouml;&szlig;en oder Formulardaten gespeichert.</p>
                                <h4>Werbe-Cookies</h4>
                                <p>Diese Cookies werden auch Targeting-Cookies genannt. Sie dienen dazu dem User individuell angepasste Werbung zu liefern. Das kann sehr praktisch, aber auch sehr nervig sein.</p>
                                <p>&Uuml;blicherweise werden Sie beim erstmaligen Besuch einer Webseite gefragt, welche dieser Cookiearten Sie zulassen m&ouml;chten. Und nat&uuml;rlich wird diese Entscheidung auch in einem Cookie gespeichert.</p>
                                <p>Wie kann ich Cookies l&ouml;schen?</p>
                                <p>Wie und ob Sie Cookies verwenden wollen, entscheiden Sie selbst. Unabh&auml;ngig von welchem Service oder welcher Website die Cookies stammen, haben Sie immer die M&ouml;glichkeit Cookies zu l&ouml;schen, nur teilweise zuzulassen oder zu deaktivieren. Zum Beispiel k&ouml;nnen Sie Cookies von Drittanbietern blockieren, aber alle anderen Cookies zulassen.</p>
                                <p>Wenn Sie feststellen m&ouml;chten, welche Cookies in Ihrem Browser gespeichert wurden, wenn Sie Cookie-Einstellungen &auml;ndern oder l&ouml;schen wollen, k&ouml;nnen Sie dies in Ihren Browser-Einstellungen finden:</p>
                                <p><a href="https://support.google.com/chrome/answer/95647?tid=311253188">Chrome: Cookies in Chrome l&ouml;schen, aktivieren und verwalten</a></p>
                                <p><a href="https://support.apple.com/de-at/guide/safari/sfri11471/mac?tid=311253188">Safari: Verwalten von Cookies und Websitedaten mit Safari</a></p>
                                <p><a href="https://support.mozilla.org/de/kb/cookies-und-website-daten-in-firefox-loschen?tid=311253188">Firefox: Cookies l&ouml;schen, um Daten zu entfernen, die Websites auf Ihrem Computer abgelegt haben</a></p>
                                <p><a href="https://support.microsoft.com/de-at/help/17442/windows-internet-explorer-delete-manage-cookies?tid=311253188">Internet Explorer: L&ouml;schen und Verwalten von Cookies</a></p>
                                <p><a href="https://support.microsoft.com/de-at/help/4027947/windows-delete-cookies?tid=311253188">Microsoft Edge: L&ouml;schen und Verwalten von Cookies</a></p>
                                <p>Falls Sie grunds&auml;tzlich keine Cookies haben wollen, k&ouml;nnen Sie Ihren Browser so einrichten, dass er Sie immer informiert, wenn ein Cookie gesetzt werden soll. So k&ouml;nnen Sie bei jedem einzelnen Cookie entscheiden, ob Sie das Cookie erlauben oder nicht. Die Vorgangsweise ist je nach Browser verschieden. Am besten ist es Sie suchen die Anleitung in Google mit dem Suchbegriff &ldquo;Cookies l&ouml;schen Chrome&rdquo; oder &ldquo;Cookies deaktivieren Chrome&rdquo; im Falle eines Chrome Browsers oder tauschen das Wort &ldquo;Chrome&rdquo; gegen den Namen Ihres Browsers, z.B. Edge, Firefox, Safari aus.</p>
                                <h4>Wie sieht es mit meinem Datenschutz aus?</h4>
                                <p>Seit 2009 gibt es die sogenannten &bdquo;Cookie-Richtlinien&ldquo;. Darin ist festgehalten, dass das Speichern von Cookies eine Einwilligung von Ihnen verlangt. Innerhalb der EU-L&auml;nder gibt es allerdings noch sehr unterschiedliche Reaktionen auf diese Richtlinien. In Deutschland wurden die Cookie-Richtlinien nicht als nationales Recht umgesetzt. Stattdessen erfolgte die Umsetzung dieser Richtlinie weitgehend in &sect; 15 Abs.3 des Telemediengesetzes (TMG).</p>
                                <p>Wenn Sie mehr &uuml;ber Cookies wissen m&ouml;chten und technischen Dokumentationen nicht scheuen, empfehlen wir <a href="https://tools.ietf.org/html/rfc6265">https://tools.ietf.org/html/rfc6265</a>, dem Request for Comments der Internet Engineering Task Force (IETF) namens &ldquo;HTTP State Management Mechanism&rdquo;.</p>
                                <h4>Speicherung pers&ouml;nlicher Daten</h4>
                                <p>Pers&ouml;nliche Daten, die Sie uns auf dieser Website elektronisch &uuml;bermitteln, wie zum Beispiel Name, E-Mail-Adresse, Adresse oder andere pers&ouml;nlichen Angaben im Rahmen der &Uuml;bermittlung eines Formulars oder Kommentaren im Blog, werden von uns gemeinsam mit dem Zeitpunkt und der IP-Adresse nur zum jeweils angegebenen Zweck verwendet, sicher verwahrt und nicht an Dritte weitergegeben.</p>
                                <p>Wir nutzen Ihre pers&ouml;nlichen Daten somit nur f&uuml;r die Kommunikation mit jenen Besuchern, die Kontakt ausdr&uuml;cklich w&uuml;nschen und f&uuml;r die Abwicklung der auf dieser Webseite angebotenen Dienstleistungen und Produkte. Wir geben Ihre pers&ouml;nlichen Daten ohne Zustimmung nicht weiter, k&ouml;nnen jedoch nicht ausschlie&szlig;en, dass diese Daten beim Vorliegen von rechtswidrigem Verhalten eingesehen werden.</p>
                                <p>Wenn Sie uns pers&ouml;nliche Daten per E-Mail schicken &ndash; somit abseits dieser Webseite &ndash; k&ouml;nnen wir keine sichere &Uuml;bertragung und den Schutz Ihrer Daten garantieren. Wir empfehlen Ihnen, vertrauliche Daten niemals unverschl&uuml;sselt per E-Mail zu &uuml;bermitteln.</p>
                                <p>Die Rechtsgrundlage besteht nach<a href="https://eur-lex.europa.eu/legal-content/DE/TXT/HTML/?uri=CELEX:32016R0679&amp;from=DE&amp;tid=311253188"> Artikel 6&nbsp; Absatz 1 a DSGVO</a> (Rechtm&auml;&szlig;igkeit der Verarbeitung) darin, dass Sie uns die Einwilligung zur Verarbeitung der von Ihnen eingegebenen Daten geben. Sie k&ouml;nnen diesen Einwilligung jederzeit widerrufen &ndash; eine formlose E-Mail reicht aus, Sie finden unsere Kontaktdaten im Impressum.</p>
                                <h4>Auswertung des Besucherverhaltens</h4>
                                <p>In der folgenden Datenschutzerkl&auml;rung informieren wir Sie dar&uuml;ber, ob und wie wir Daten Ihres Besuchs dieser Website auswerten. Die Auswertung der gesammelten Daten erfolgt in der Regel anonym und wir k&ouml;nnen von Ihrem Verhalten auf dieser Website nicht auf Ihre Person schlie&szlig;en.</p>
                                <p>Mehr &uuml;ber M&ouml;glichkeiten dieser Auswertung der Besuchsdaten zu widersprechen erfahren Sie in der folgenden Datenschutzerkl&auml;rung.</p>
                                <h3>TLS-Verschl&uuml;sselung mit https</h3>
                                <p>Wir verwenden https um Daten abh&ouml;rsicher im Internet zu &uuml;bertragen (Datenschutz durch Technikgestaltung<a href="https://eur-lex.europa.eu/legal-content/DE/TXT/HTML/?uri=CELEX:32016R0679&amp;from=DE&amp;tid=311253188"> Artikel 25 Absatz 1 DSGVO</a>). Durch den Einsatz von TLS (Transport Layer Security), einem Verschl&uuml;sselungsprotokoll zur sicheren Daten&uuml;bertragung im Internet k&ouml;nnen wir den Schutz vertraulicher Daten sicherstellen. Sie erkennen die Benutzung dieser Absicherung der Daten&uuml;bertragung am kleinen Schlo&szlig;symbol links oben im Browser und der Verwendung des Schemas https (anstatt http) als Teil unserer Internetadresse.</p>
                                <p>&nbsp;</p>
                                <h3>Google Analytics Datenschutzerkl&auml;rung</h3>
                                <p>Wir verwenden auf unserer Website das Analyse-Tracking Tool Google Analytics (GA) des amerikanischen Unternehmens Google Inc. F&uuml;r den europ&auml;ischen Raum ist das Unternehmen Google Ireland Limited (Gordon House, Barrow Street Dublin 4, Irland) f&uuml;r alle Google-Dienste verantwortlich. Google Analytics sammelt Daten &uuml;ber Ihre Handlungen auf unserer Website. Wenn Sie beispielsweise einen Link anklicken, wird diese Aktion in einem Cookie gespeichert und an Google Analytics versandt. Mithilfe der Berichte, die wir von Google Analytics erhalten, k&ouml;nnen wir unsere Website und unser Service besser an Ihre W&uuml;nsche anpassen. Im Folgenden gehen wir n&auml;her auf das Tracking Tool ein und informieren Sie vor allem dar&uuml;ber, welche Daten gespeichert werden und wie Sie das verhindern k&ouml;nnen.</p>
                                <h4>Was ist Google Analytics?</h4>
                                <p>Google Analytics ist ein Trackingtool, das der Datenverkehrsanalyse unserer Website dient. Damit Google Analytics funktioniert, wird ein Tracking-Code in den Code unserer Website eingebaut. Wenn Sie unsere Website besuchen, zeichnet dieser Code verschiedene Handlungen auf, die Sie auf unserer Website ausf&uuml;hren. Sobald Sie unsere Website verlassen, werden diese Daten an die Google-Analytics-Server gesendet und dort gespeichert.</p>
                                <p>Google verarbeitet die Daten und wir bekommen Berichte &uuml;ber Ihr Userverhalten. Dabei kann es sich unter anderem um folgende Berichte handeln:</p>
                                <ul>
                                <li>Zielgruppenberichte: &Uuml;ber Zielgruppenberichte lernen wir unsere User besser kennen und wissen genauer, wer sich f&uuml;r unser Service interessiert.</li>
                                <li>Anzeigeberichte: Durch Anzeigeberichte k&ouml;nnen wir unsere Onlinewerbung leichter analysieren und verbessern.</li>
                                <li>Akquisitionsberichte: Akquisitionsberichte geben uns hilfreiche Informationen dar&uuml;ber, wie wir mehr Menschen f&uuml;r unser Service begeistern k&ouml;nnen.</li>
                                <li>Verhaltensberichte: Hier erfahren wir, wie Sie mit unserer Website interagieren. Wir k&ouml;nnen nachvollziehen welchen Weg Sie auf unserer Seite zur&uuml;cklegen und welche Links Sie anklicken.</li>
                                <li>Conversionsberichte: Conversion nennt man einen Vorgang, bei dem Sie aufgrund einer Marketing-Botschaft eine gew&uuml;nschte Handlung ausf&uuml;hren. Zum Beispiel, wenn Sie von einem reinen Websitebesucher zu einem K&auml;ufer oder Newsletter-Abonnent werden. Mithilfe dieser Berichte erfahren wir mehr dar&uuml;ber, wie unsere Marketing-Ma&szlig;nahmen bei Ihnen ankommen. So wollen wir unsere Conversionrate steigern.</li>
                                <li>Echtzeitberichte: Hier erfahren wir immer sofort, was gerade auf unserer Website passiert. Zum Beispiel sehen wir wie viele User gerade diesen Text lesen.</li>
                                </ul>
                                <h4>Warum verwenden wir Google Analytics auf unserer Webseite?</h4>
                                <p>Unser Ziel mit dieser Website ist klar: Wir wollen Ihnen das bestm&ouml;gliche Service bieten. Die Statistiken und Daten von Google Analytics helfen uns dieses Ziel zu erreichen.</p>
                                <p>Die statistisch ausgewerteten Daten zeigen uns ein klares Bild von den St&auml;rken und Schw&auml;chen unserer Website. Einerseits k&ouml;nnen wir unsere Seite so optimieren, dass sie von interessierten Menschen auf Google leichter gefunden wird. Andererseits helfen uns die Daten, Sie als Besucher besser zu verstehen. Wir wissen somit sehr genau, was wir an unserer Website verbessern m&uuml;ssen, um Ihnen das bestm&ouml;gliche Service zu bieten. Die Daten dienen uns auch, unsere Werbe- und Marketing-Ma&szlig;nahmen individueller und kosteng&uuml;nstiger durchzuf&uuml;hren. Schlie&szlig;lich macht es nur Sinn, unsere Produkte und Dienstleistungen Menschen zu zeigen, die sich daf&uuml;r interessieren.</p>
                                <h4>Welche Daten werden von Google Analytics gespeichert?</h4>
                                <p>Google Analytics erstellt mithilfe eines Tracking-Codes eine zuf&auml;llige, eindeutige ID, die mit Ihrem Browser-Cookie verbunden ist. So erkennt Sie Google Analytics als neuen User. Wenn Sie das n&auml;chste Mal unsere Seite besuchen, werden Sie als &bdquo;wiederkehrender&ldquo; User erkannt. Alle gesammelten Daten werden gemeinsam mit dieser User-ID gespeichert. So ist es &uuml;berhaupt erst m&ouml;glich pseudonyme Userprofile auszuwerten.</p>
                                <p>Durch Kennzeichnungen wie Cookies und App-Instanz-IDs werden Ihre Interaktionen auf unserer Website gemessen. Interaktionen sind alle Arten von Handlungen, die Sie auf unserer Website ausf&uuml;hren. Wenn Sie auch andere Google-Systeme (wie z.B. ein Google-Konto) n&uuml;tzen, k&ouml;nnen &uuml;ber Google Analytics generierte Daten mit Drittanbieter-Cookies verkn&uuml;pft werden. Google gibt keine Google Analytics-Daten weiter, au&szlig;er wir als Websitebetreiber genehmigen das. Zu Ausnahmen kann es kommen, wenn es gesetzlich erforderlich ist.</p>
                                <p>Folgende Cookies werden von Google Analytics verwendet:</p>
                                <p><strong>Name:</strong> _ga</p>
                                <p><strong>Wert: </strong>2.1326744211.152311253188-5</p>
                                <p><strong>Verwendungszweck:</strong> Standardm&auml;&szlig;ig verwendet analytics.js das Cookie _ga, um die User-ID zu speichern. Grunds&auml;tzlich dient es zur Unterscheidung der Webseitenbesucher.</p>
                                <p><strong>Ablaufdatum:</strong> nach 2 Jahren</p>
                                <p><strong>Name:</strong> _gid</p>
                                <p><strong>Wert: </strong>2.1687193234.152311253188-1</p>
                                <p><strong>Verwendungszweck:</strong> Das Cookie dient auch zur Unterscheidung der Webseitenbesucher.</p>
                                <p><strong>Ablaufdatum:</strong> nach 24 Stunden</p>
                                <p><strong>Name:</strong> _gat_gtag_UA_&lt;property-id&gt;</p>
                                <p><strong>Wert:</strong> 1</p>
                                <p><strong>Verwendungszweck:</strong> Wird zum Senken der Anforderungsrate verwendet. Wenn Google Analytics &uuml;ber den Google Tag Manager bereitgestellt wird, erh&auml;lt dieser Cookie den Namen _dc_gtm_ &lt;property-id&gt;.</p>
                                <p><strong>Ablaufdatum: </strong>nach 1 Minute</p>
                                <p><strong>Name:</strong> AMP_TOKEN</p>
                                <p><strong>Wert:</strong> keine Angaben</p>
                                <p><strong>Verwendungszweck:</strong> Das Cookie hat einen Token, mit dem eine User ID vom AMP-Client-ID-Dienst abgerufen werden kann. Andere m&ouml;gliche Werte weisen auf eine Abmeldung, eine Anfrage oder einen Fehler hin.</p>
                                <p><strong>Ablaufdatum:</strong> nach 30 Sekunden bis zu einem Jahr</p>
                                <p><strong>Name:</strong> __utma</p>
                                <p><strong>Wert: </strong>1564498958.1564498958.1564498958.1</p>
                                <p><strong>Verwendungszweck:</strong> Mit diesem Cookie kann man Ihr Verhalten auf der Website verfolgen und die Leistung messen. Das Cookie wird jedes Mal aktualisiert, wenn Informationen an Google Analytics gesendet werden.</p>
                                <p><strong>Ablaufdatum:</strong> nach 2 Jahren</p>
                                <p><strong>Name:</strong> __utmt</p>
                                <p><strong>Wert:</strong> 1</p>
                                <p><strong>Verwendungszweck:</strong> Das Cookie wird wie _gat_gtag_UA_&lt;property-id&gt; zum Drosseln der Anforderungsrate verwendet.</p>
                                <p><strong>Ablaufdatum:</strong> nach 10 Minuten</p>
                                <p><strong>Name:</strong> __utmb</p>
                                <p><strong>Wert: </strong>3.10.1564498958</p>
                                <p><strong>Verwendungszweck:</strong> Dieses Cookie wird verwendet, um neue Sitzungen zu bestimmen. Es wird jedes Mal aktualisiert, wenn neue Daten bzw. Infos an Google Analytics gesendet werden.</p>
                                <p><strong>Ablaufdatum:</strong> nach 30 Minuten</p>
                                <p><strong>Name:</strong> __utmc</p>
                                <p><strong>Wert:</strong> 167421564</p>
                                <p><strong>Verwendungszweck:</strong> Dieses Cookie wird verwendet, um neue Sitzungen f&uuml;r wiederkehrende Besucher festzulegen. Dabei handelt es sich um ein Session-Cookie, und es wird nur solange gespeichert, bis Sie den Browser wieder schlie&szlig;en.</p>
                                <p><strong>Ablaufdatum:</strong> Nach Schlie&szlig;ung des Browsers</p>
                                <p><strong>Name:</strong> __utmz</p>
                                <p><strong>Wert:</strong> m|utmccn=(referral)|utmcmd=referral|utmcct=/</p>
                                <p><strong>Verwendungszweck:</strong> Das Cookie wird verwendet, um die Quelle des Besucheraufkommens auf unserer Website zu identifizieren. Das hei&szlig;t, das Cookie speichert, von wo Sie auf unsere Website gekommen sind. Das kann eine andere Seite bzw. eine Werbeschaltung gewesen sein.</p>
                                <p><strong>Ablaufdatum:</strong> nach 6 Monaten</p>
                                <p><strong>Name:</strong> __utmv</p>
                                <p><strong>Wert:</strong> keine Angabe</p>
                                <p><strong>Verwendungszweck:</strong> Das Cookie wird verwendet, um benutzerdefinierte Userdaten zu speichern. Es wird immer aktualisiert, wenn Informationen an Google Analytics gesendet werden.</p>
                                <p><strong>Ablaufdatum:</strong> nach 2 Jahren</p>
                                <p><strong>Anmerkung:</strong> Diese Aufz&auml;hlung kann keinen Anspruch auf Vollst&auml;ndigkeit erheben, da Google die Wahl seiner Cookies immer wieder ver&auml;ndert.</p>
                                <p>Hier zeigen wir Ihnen einen &Uuml;berblick &uuml;ber die wichtigsten Daten, die mit Google Analytics erhoben werden:</p>
                                <p><strong>Heatmaps:</strong> Google legt sogenannte Heatmaps an. &Uuml;ber Heatmaps sieht man genau jene Bereiche, die Sie anklicken. So bekommen wir Informationen, wo Sie auf unserer Seite &bdquo;unterwegs&ldquo; sind.</p>
                                <p><strong>Sitzungsdauer:</strong> Als Sitzungsdauer bezeichnet Google die Zeit, die Sie auf unserer Seite verbringen, ohne die Seite zu verlassen. Wenn Sie 20 Minuten inaktiv waren, endet die Sitzung automatisch.</p>
                                <p><strong>Absprungrate</strong> (engl. Bouncerate): Von einem Absprung ist die Rede, wenn Sie auf unserer Website nur eine Seite ansehen und dann unsere Website wieder verlassen.</p>
                                <p><strong>Kontoerstellung:</strong> Wenn Sie auf unserer Website ein Konto erstellen bzw. eine Bestellung machen, erhebt Google Analytics diese Daten.</p>
                                <p><strong>IP-Adresse:</strong> Die IP-Adresse wird nur in gek&uuml;rzter Form dargestellt, damit keine eindeutige Zuordnung m&ouml;glich ist.</p>
                                <p><strong>Standort:</strong> &Uuml;ber die IP-Adresse kann das Land und Ihr ungef&auml;hrer Standort bestimmt werden. Diesen Vorgang bezeichnet man auch als IP- Standortbestimmung.</p>
                                <p><strong>Technische Informationen:</strong> Zu den technischen Informationen z&auml;hlen unter anderem Ihr Browsertyp, Ihr Internetanbieter oder Ihre Bildschirmaufl&ouml;sung.</p>
                                <p><strong>Herkunftsquelle:</strong> Google Analytics beziehungsweise uns, interessiert nat&uuml;rlich auch &uuml;ber welche Website oder welche Werbung Sie auf unsere Seite gekommen sind.</p>
                                <p>Weitere Daten sind Kontaktdaten, etwaige Bewertungen, das Abspielen von Medien (z.B., wenn Sie ein Video &uuml;ber unsere Seite abspielen), das Teilen von Inhalten &uuml;ber Social Media oder das Hinzuf&uuml;gen zu Ihren Favoriten. Die Aufz&auml;hlung hat keinen Vollst&auml;ndigkeitsanspruch und dient nur zu einer allgemeinen Orientierung der Datenspeicherung durch Google Analytics.</p>
                                <h4><strong>Wie lange und wo werden die Daten gespeichert?</strong></h4>
                                <p>Google hat Ihre Server auf der ganzen Welt verteilt. Die meisten Server befinden sich in Amerika und folglich werden Ihre Daten meist auf amerikanischen Servern gespeichert. Hier k&ouml;nnen Sie genau nachlesen wo sich die Google-Rechenzentren befinden:<a href="https://www.google.com/about/datacenters/inside/locations/?hl=de"> https://www.google.com/about/datacenters/inside/locations/?hl=de</a></p>
                                <p>Ihre Daten werden auf verschiedenen physischen Datentr&auml;gern verteilt. Das hat den Vorteil, dass die Daten schneller abrufbar sind und vor Manipulation besser gesch&uuml;tzt sind. In jedem Google-Rechenzentrum gibt es entsprechende Notfallprogramme f&uuml;r Ihre Daten. Wenn beispielsweise die Hardware bei Google ausf&auml;llt oder Naturkatastrophen Server lahmlegen, bleibt das Risiko einer Dienstunterbrechung bei Google dennoch gering.</p>
                                <p>Standardisiert ist bei Google Analytics eine Aufbewahrungsdauer Ihrer Userdaten von 26 Monaten eingestellt. Dann werden Ihre Userdaten gel&ouml;scht. Allerdings haben wir die M&ouml;glichkeit, die Aufbewahrungsdauer von Nutzdaten selbst zu w&auml;hlen. Daf&uuml;r stehen uns f&uuml;nf Varianten zur Verf&uuml;gung:</p>
                                <ul>
                                <li>L&ouml;schung nach 14 Monaten</li>
                                <li>L&ouml;schung nach 26 Monaten</li>
                                <li>L&ouml;schung nach 38 Monaten</li>
                                <li>L&ouml;schung nach 50 Monaten</li>
                                <li>Keine automatische L&ouml;schung</li>
                                </ul>
                                <p>Wenn der festgelegte Zeitraum abgelaufen ist, werden einmal im Monat die Daten gel&ouml;scht. Diese Aufbewahrungsdauer gilt f&uuml;r Ihre Daten, die mit Cookies, Usererkennung und Werbe-IDs (z.B. Cookies der DoubleClick-Domain) verkn&uuml;pft sind. Berichtergebnisse basieren auf aggregierten Daten und werden unabh&auml;ngig von Nutzerdaten gespeichert. Aggregierte Daten sind eine Zusammenschmelzung von Einzeldaten zu einer gr&ouml;&szlig;eren Einheit.</p>
                                <h4>Wie kann ich meine Daten l&ouml;schen bzw. die Datenspeicherung verhindern?</h4>
                                <p>Nach dem Datenschutzrecht der Europ&auml;ischen Union haben Sie das Recht, Auskunft &uuml;ber Ihre Daten zu erhalten, sie zu aktualisieren, zu l&ouml;schen oder einzuschr&auml;nken. Mithilfe des Browser-Add-ons zur Deaktivierung von Google Analytics-JavaScript (ga.js, analytics.js, dc.js) verhindern Sie, dass Google Analytics Ihre Daten verwendet. Das Browser-Add-on k&ouml;nnen Sie unter<a href="https://tools.google.com/dlpage/gaoptout?hl=de"> https://tools.google.com/dlpage/gaoptout?hl=de</a> runterladen und installieren. Beachten Sie bitte, dass durch dieses Add-on nur die Datenerhebung durch Google Analytics deaktiviert wird.</p>
                                <p>Falls Sie grunds&auml;tzlich Cookies (unabh&auml;ngig von Google Analytics) deaktivieren, l&ouml;schen oder verwalten wollen, gibt es f&uuml;r jeden Browser eine eigene Anleitung:</p>
                                <p><a href="https://support.google.com/chrome/answer/95647?tid=311253188">Chrome: Cookies in Chrome l&ouml;schen, aktivieren und verwalten</a></p>
                                <p><a href="https://support.apple.com/de-at/guide/safari/sfri11471/mac?tid=311253188">Safari: Verwalten von Cookies und Websitedaten mit Safari</a></p>
                                <p><a href="https://support.mozilla.org/de/kb/cookies-und-website-daten-in-firefox-loschen?tid=311253188">Firefox: Cookies l&ouml;schen, um Daten zu entfernen, die Websites auf Ihrem Computer abgelegt haben</a></p>
                                <p><a href="https://support.microsoft.com/de-at/help/17442/windows-internet-explorer-delete-manage-cookies?tid=311253188">Internet Explorer: L&ouml;schen und Verwalten von Cookies</a></p>
                                <p><a href="https://support.microsoft.com/de-at/help/4027947/windows-delete-cookies?tid=311253188">Microsoft Edge: L&ouml;schen und Verwalten von Cookies</a></p>
                                <p>Google Analytics ist aktiver Teilnehmer beim EU-U.S. Privacy Shield Framework, wodurch der korrekte und sichere Datentransfer pers&ouml;nlicher Daten geregelt wird. Mehr Informationen dazu finden Sie auf<a href="https://www.privacyshield.gov/participant?id=a2zt000000001L5AAI"> https://www.privacyshield.gov/participant?id=a2zt000000001L5AAI&amp;tid=311253188</a>. Wir hoffen wir konnten Ihnen die wichtigsten Informationen rund um die Datenverarbeitung von Google Analytics n&auml;herbringen. Wenn Sie mehr &uuml;ber den Tracking-Dienst erfahren wollen, empfehlen wir diese beiden Links:<a href="http://www.google.com/analytics/terms/de.html"> http://www.google.com/analytics/terms/de.html</a> und<a href="https://support.google.com/analytics/answer/6004245?hl=de"> https://support.google.com/analytics/answer/6004245?hl=de</a>.</p>
                                <h2>Google Analytics IP-Anonymisierung</h2>
                                <p>Wir haben auf dieser Webseite die IP-Adressen-Anonymisierung von Google Analytics implementiert. Diese Funktion wurde von Google entwickelt, damit diese Webseite die geltenden Datenschutzbestimmungen und Empfehlungen der lokalen Datenschutzbeh&ouml;rden einhalten kann, wenn diese eine Speicherung der vollst&auml;ndigen IP-Adresse untersagen. Die Anonymisierung bzw. Maskierung der IP findet statt, sobald die IP-Adressen im Google Analytics-Datenerfassungsnetzwerk eintreffen und bevor eine Speicherung oder Verarbeitung der Daten stattfindet.</p>
                                <p>Mehr Informationen zur IP-Anonymisierung finden Sie auf <a href="https://support.google.com/analytics/answer/2763052?hl=de">https://support.google.com/analytics/answer/2763052?hl=de</a>.</p>
                                <h2>Google Analytics Berichte zu demografischen Merkmalen und Interessen</h2>
                                <p>Wir haben in Google Analytics die Funktionen f&uuml;r Werbeberichte eingeschaltet. Die Berichte zu demografischen Merkmalen und Interessen enthalten Angaben zu Alter, Geschlecht und Interessen. Damit k&ouml;nnen wir uns &ndash; ohne diese Daten einzelnen Personen zuordnen zu k&ouml;nnen &ndash; ein besseres Bild von unseren Nutzern machen. Mehr &uuml;ber die Werbefunktionen erfahren Sie<a href="https://support.google.com/analytics/answer/3450482?hl=de_AT&amp;utm_id=ad"> auf https://support.google.com/analytics/answer/3450482?hl=de_AT&amp;utm_id=ad</a>.</p>
                                <p>Sie k&ouml;nnen die Nutzung der Aktivit&auml;ten und Informationen Ihres Google Kontos unter &ldquo;Einstellungen f&uuml;r Werbung&rdquo; auf<a href="https://adssettings.google.com/authenticated"> https://adssettings.google.com/authenticated</a> per Checkbox beenden.</p>
                                <h2>Google Analytics Zusatz zur Datenverarbeitung</h2>
                                <p>Wir haben mit Google einen Direktkundenvertrag zur Verwendung von Google Analytics abgeschlossen, indem wir den &ldquo;Zusatz zur Datenverarbeitung&rdquo; in Google Analytics akzeptiert haben.</p>
                                <p>Mehr &uuml;ber den Zusatz zur Datenverarbeitung f&uuml;r Google Analytics finden Sie hier:<a href="https://support.google.com/analytics/answer/3379636?hl=de&amp;utm_id=ad"> https://support.google.com/analytics/answer/3379636?hl=de&amp;utm_id=ad</a></p>
                                <h2>Facebook-Pixel Datenschutzerkl&auml;rung</h2>
                                <p>Wir verwenden auf unserer Webseite das Facebook-Pixel von Facebook. Daf&uuml;r haben wir einen Code auf unserer Webseite implementiert. Der Facebook-Pixel ist ein Ausschnitt aus JavaScript-Code, der eine Ansammlung von Funktionen l&auml;dt, mit denen Facebook Ihre Userhandlungen verfolgen kann, sofern Sie &uuml;ber Facebook-Ads auf unsere Webseite gekommen sind. Wenn Sie beispielsweise ein Produkt auf unserer Webseite erwerben, wird das Facebook-Pixel ausgel&ouml;st und speichert Ihre Handlungen auf unserer Webseite in einem oder mehreren Cookies. Diese Cookies erm&ouml;glichen es Facebook Ihre Userdaten (Kundendaten wie IP-Adresse, User-ID) mit den Daten Ihres Facebook-Kontos abzugleichen. Dann l&ouml;scht Facebook diese Daten wieder. Die erhobenen Daten sind f&uuml;r uns anonym und nicht einsehbar und werden nur im Rahmen von Werbeanzeigenschaltungen nutzbar. Wenn Sie selbst Facebook-User sind und angemeldet sind, wird der Besuch unserer Webseite automatisch Ihrem Facebook-Benutzerkonto zugeordnet.</p>
                                <p>Wir wollen unsere Dienstleistungen bzw. Produkte nur jenen Menschen zeigen, die sich auch wirklich daf&uuml;r interessieren. Mithilfe von Facebook-Pixel k&ouml;nnen unsere Werbema&szlig;nahmen besser auf Ihre W&uuml;nsche und Interessen abgestimmt werden. So bekommen Facebook-User (sofern sie personalisierte Werbung erlaubt haben) passende Werbung zu sehen. Weiters verwendet Facebook die erhobenen Daten zu Analysezwecken und eigenen Werbeanzeigen.</p>
                                <p>Im Folgenden zeigen wir Ihnen jene Cookies, die durch das Einbinden von Facebook-Pixel auf einer Testseite gesetzt wurden. Bitte beachten Sie, dass dies nur Beispiel-Cookies sind. Je nach Interaktion auf unserer Webseite werden unterschiedliche Cookies gesetzt.</p>
                                <p><strong>Name:</strong> _fbp</p>
                                <p><strong>Wert:</strong> fb.1.1568287647279.257405483-6311253188-7</p>
                                <p><strong>Verwendungszweck:</strong> Dieses Cookie verwendet Facebook, um Werbeprodukte anzuzeigen.</p>
                                <p><strong>Ablaufdatum:</strong> nach 3 Monaten</p>
                                <p><strong>Name:</strong> fr</p>
                                <p><strong>Wert:</strong> 0aPf312HOS5Pboo2r..Bdeiuf&hellip;1.0.Bdeiuf.</p>
                                <p><strong>Verwendungszweck:</strong> Dieses Cookie wird verwendet, damit Facebook-Pixel auch ordentlich funktioniert.</p>
                                <p><strong>Ablaufdatum:</strong> nach 3 Monaten</p>
                                <p><strong>Name:</strong> comment_author_50ae8267e2bdf1253ec1a5769f48e062311253188-3</p>
                                <p><strong>Wert:</strong> Name des Autors</p>
                                <p><strong>Verwendungszweck:</strong> Dieses Cookie speichert den Text und den Namen eines Users, der beispielsweise einen Kommentar hinterl&auml;sst.</p>
                                <p><strong>Ablaufdatum:</strong> nach 12 Monaten</p>
                                <p><strong>Name:</strong> comment_author_url_50ae8267e2bdf1253ec1a5769f48e062</p>
                                <p><strong>Wert:</strong> https%3A%2F%2Fwww.testseite&hellip;%2F (URL des Autors)</p>
                                <p><strong>Verwendungszweck:</strong> Dieses Cookie speichert die URL der Website, die der User in einem Textfeld auf unserer Webseite eingibt.</p>
                                <p><strong>Ablaufdatum:</strong> nach 12 Monaten</p>
                                <p><strong>Name:</strong> comment_author_email_50ae8267e2bdf1253ec1a5769f48e062</p>
                                <p><strong>Wert:</strong> E-Mail-Adresse des Autors</p>
                                <p><strong>Verwendungszweck:</strong> Dieses Cookie speichert die E-Mail-Adresse des Users, sofern er sie auf der Website bekannt gegeben hat.</p>
                                <p><strong>Ablaufdatum:</strong> nach 12 Monaten</p>
                                <p><strong>Anmerkung: </strong>Die oben genannten Cookies beziehen sich auf ein individuelles Userverhalten. Speziell bei der Verwendung von Cookies sind Ver&auml;nderungen bei Facebook nie auszuschlie&szlig;en.</p>
                                <p>Sofern Sie bei Facebook angemeldet sind, k&ouml;nnen Sie Ihre Einstellungen f&uuml;r Werbeanzeigen unter<a href="https://www.facebook.com/ads/preferences/?entry_product=ad_settings_screen"> https://www.facebook.com/ads/preferences/?entry_product=ad_settings_screen</a> selbst ver&auml;ndern. Falls Sie kein Facebook-User sind, k&ouml;nnen Sie auf<a href="http://www.youronlinechoices.com/de/praferenzmanagement/?tid=311253188"> http://www.youronlinechoices.com/de/praferenzmanagement/</a> grunds&auml;tzlich Ihre nutzungsbasierte Online-Werbung verwalten. Dort haben Sie die M&ouml;glichkeit, Anbieter zu deaktivieren bzw. zu aktivieren.</p>
                                <p>Wenn Sie mehr &uuml;ber den Datenschutz von Facebook erfahren wollen, empfehlen wir Ihnen die eigenen Datenrichtlinien des Unternehmens auf<a href="https://www.facebook.com/policy.php"> https://www.facebook.com/policy.php</a>.</p>
                                <h2>Google Tag Manager Datenschutzerkl&auml;rung</h2>
                                <p>F&uuml;r unsere Website verwenden wir den Google Tag Manager des Unternehmens Google Inc. F&uuml;r den europ&auml;ischen Raum ist das Unternehmen Google Ireland Limited (Gordon House, Barrow Street Dublin 4, Irland) f&uuml;r alle Google-Dienste verantwortlich. Dieser Tag Manager ist eines von vielen hilfreichen Marketing-Produkten von Google. &Uuml;ber den Google Tag Manager k&ouml;nnen wir Code-Abschnitte von diversen Trackingtools, die wir auf unserer Webseite verwenden, zentral einbauen und verwalten.</p>
                                <p>In dieser Datenschutzerkl&auml;rung wollen wir Ihnen genauer erkl&auml;ren was der Google Tag Manager macht, warum wir ihn verwenden und in welcher Form Daten verarbeitet werden.</p>
                                <h3>Was ist der Google Tag Manager?</h3>
                                <p>Der Google Tag Manager ist ein Organisationstool, mit dem wir Webseiten-Tags zentral und &uuml;ber eine Benutzeroberfl&auml;che einbinden und verwalten k&ouml;nnen. Als Tags bezeichnet man kleine Code-Abschnitte, die beispielsweise Ihre Aktivit&auml;ten auf unserer Webseite aufzeichnen (tracken). Daf&uuml;r werden JavaScript-Code-Abschnitte in den Quelltext unserer Seite eingesetzt. Die Tags stammen oft von google-internen Produkten wie Google Ads oder Google Analytics, aber auch Tags von anderen Unternehmen k&ouml;nnen &uuml;ber den Manager eingebunden und verwaltet werden. Solche Tags &uuml;bernehmen unterschiedliche Aufgaben. Sie k&ouml;nnen Browserdaten sammeln, Marketingtools mit Daten f&uuml;ttern, Buttons einbinden, Cookies setzen und auch Nutzer &uuml;ber mehrere Webseiten hinweg verfolgen.</p>
                                <h3>Warum verwenden wir den Google Tag Manager f&uuml;r unserer Webseite?</h3>
                                <p>Wie sagt man so sch&ouml;n: Organisation ist die halbe Miete! Und das betrifft nat&uuml;rlich auch die Pflege unserer Webseite. Um unsere Webseite f&uuml;r Sie und alle Menschen, die sich f&uuml;r unsere Produkte und Dienstleistungen interessieren, so gut wie m&ouml;glich zu gestalten, brauchen wir diverse Trackingtools wie beispielsweise Google Analytics. Die erhobenen Daten dieser Tools zeigen uns, was Sie am meisten interessiert, wo wir unsere Leistungen verbessern k&ouml;nnen und welchen Menschen wir unsere Angebote noch zeigen sollten. Und damit dieses Tracking funktioniert, m&uuml;ssen wir entsprechende JavaScript-Codes in unsere Webseite einbinden. Grunds&auml;tzlich k&ouml;nnten wir jeden Code-Abschnitt der einzelnen Tracking-Tools separat in unseren Quelltext einbauen. Das erfordert allerdings relativ viel Zeit und man verliert leicht den &Uuml;berblick. Darum n&uuml;tzen wir den Google Tag Manager. Wir k&ouml;nnen die n&ouml;tigen Skripte einfach einbauen und von einem Ort aus verwalten. Zudem bietet der Google Tag Manager eine leicht zu bedienende Benutzeroberfl&auml;che und man ben&ouml;tigt keine Programmierkenntnisse. So schaffen wir es, Ordnung in unserem Tag-Dschungel zu halten.</p>
                                <h3>Welche Daten werden vom Google Tag Manager gespeichert?</h3>
                                <p>Der Tag Manager selbst ist eine Domain, die keine Cookies setzt und keine Daten speichert. Er fungiert als blo&szlig;er &bdquo;Verwalter&ldquo; der implementierten Tags. Die Daten erfassen die einzelnen Tags der unterschiedlichen Web-Analysetools. Die Daten werden im Google Tag Manager quasi zu den einzelnen Tracking-Tools durchgeschleust und nicht gespeichert.</p>
                                <p>Ganz anders sieht das allerdings mit den eingebundenen Tags der verschiedenen Web-Analysetools, wie zum Beispiel Google Analytics, aus. Je nach Analysetool werden meist mit Hilfe von Cookies verschiedene Daten &uuml;ber Ihr Webverhalten gesammelt, gespeichert und verarbeitet. Daf&uuml;r lesen Sie bitte unsere Datenschutztexte zu den einzelnen Analyse- und Trackingtools, die wir auf unserer Webseite verwenden.</p>
                                <p>In den Kontoeinstellungen des Tag Managers haben wir Google erlaubt, dass Google anonymisierte Daten von uns erh&auml;lt. Dabei handelt es sich aber nur um die Verwendung und Nutzung unseres Tag Managers und nicht um Ihre Daten, die &uuml;ber die Code-Abschnitte gespeichert werden. Wir erm&ouml;glichen Google und anderen, ausgew&auml;hlte Daten in anonymisierter Form zu erhalten. Wir stimmen somit der anonymen Weitergabe unseren Website-Daten zu. Welche zusammengefassten und anonymen Daten genau weitergeleitet werden, konnten wir &ndash; trotz langer Recherche &ndash; nicht in Erfahrung bringen. Auf jeden Fall l&ouml;scht Google dabei alle Infos, die unsere Webseite identifizieren k&ouml;nnten. Google fasst die Daten mit Hunderten anderen anonymen Webseiten-Daten zusammen und erstellt, im Rahmen von Benchmarking-Ma&szlig;nahmen, Usertrends. Bei Benchmarking werden eigene Ergebnisse mit jenen der Mitbewerber verglichen. Auf Basis der erhobenen Informationen k&ouml;nnen Prozesse optimiert werden.</p>
                                <h3>Wie lange und wo werden die Daten gespeichert?</h3>
                                <p>Wenn Google Daten speichert, dann werden diese Daten auf den eigenen Google-Servern gespeichert. Die Server sind auf der ganzen Welt verteilt. Die meisten befinden sich in Amerika. Unter<a href="https://www.google.com/about/datacenters/inside/locations/?hl=de"> https://www.google.com/about/datacenters/inside/locations/?hl=de</a> k&ouml;nnen Sie genau nachlesen, wo sich die Google-Server befinden.</p>
                                <p>Wie lange die einzelnen Tracking-Tools Daten von Ihnen speichern, entnehmen Sie unseren individuellen Datenschutztexten zu den einzelnen Tools.</p>
                                <h3>Wie kann ich meine Daten l&ouml;schen bzw. die Datenspeicherung verhindern?</h3>
                                <p>Der Google Tag Manager selbst setzt keine Cookies, sondern verwaltet Tags verschiedener Tracking-Webseiten. In unseren Datenschutztexten zu den einzelnen Tracking-Tools, finden Sie detaillierte Informationen wie Sie Ihre Daten l&ouml;schen bzw. verwalten k&ouml;nnen.</p>
                                <p>Google ist aktiver Teilnehmer beim EU-U.S. Privacy Shield Framework, wodurch der korrekte und sichere Datentransfer pers&ouml;nlicher Daten geregelt wird. Mehr Informationen dazu finden Sie auf<a href="https://www.privacyshield.gov/participant?id=a2zt000000001L5AAI"> https://www.privacyshield.gov/participant?id=a2zt000000001L5AAI&amp;tid=311253188</a>. Wenn Sie mehr &uuml;ber den Google Tag Manager erfahren wollen, empfehlen wir Ihnen die FAQs unter<a href="https://www.google.com/intl/de/tagmanager/faq.html"> https://www.google.com/intl/de/tagmanager/faq.html</a>.</p>',
                'meta_data' => 'Politika privatnosti',
                'language' => 'hr',
                'version' => 'v1',
                'created_at' => now(),
                'updated_at' => now(),
            ],
            [
                'id' => 8,
                'title' => 'Privacy Policy',
                'slug' => 'privacy-policy',
                'body' => '<h1><strong>Datenschutzerkl&auml;rung</strong></h1>
                                <h2>Begriffsbestimmung</h2>
                                <p><span style="font-weight: 400;">Nach Art. 4 Nr. 1 DSGVO sind personenbezogene Daten alle Informationen, die sich auf eine identifizierte oder identifizierbare nat&uuml;rliche Person beziehen; als identifizierbar wird eine nat&uuml;rliche Person angesehen, die direkt oder indirekt, insbesondere mittels Zuordnung zu einer Kennung wie einem Namen, zu einer Kennnummer, zu Standortdaten, zu einer Online-Kennung oder zu einem oder mehreren besonderen Merkmalen identifiziert werden kann, die Ausdruck der physischen, physiologischen, genetischen, psychischen, wirtschaftlichen, kulturellen oder sozialen Identit&auml;t dieser nat&uuml;rlichen Person sind.</span></p>
                                <p><span style="font-weight: 400;">Nach Art. 4 Nr. 2 DSGVO bezeichnet der Ausdruck "Verarbeitung" jeden mit oder ohne Hilfe automatisierter Verfahren ausgef&uuml;hrten Vorgang oder jede solche Vorgangsreihe im Zusammenhang mit personenbezogenen Daten wie das Erheben, das Erfassen, die Organisation, das Ordnen, die Speicherung, die Anpassung oder Ver&auml;nderung, das Auslesen, das Abfragen, die Verwendung, die Offenlegung durch &Uuml;bermittlung, Verbreitung oder eine andere Form der Bereitstellung, den Abgleich oder die Verkn&uuml;pfung, die Einschr&auml;nkung, das L&ouml;schen oder die Vernichtung;</span></p>
                                <p><span style="font-weight: 400;">Verantwortlicher</span></p>
                                <p><span style="font-weight: 400;">romic WebConsulting<br /></span><span style="font-weight: 400;">Berlinerstra&szlig;e 1b<br /></span><span style="font-weight: 400;">50259 Pulheim</span></p>
                                <p>&nbsp;</p>
                                <p><span style="font-weight: 400;">Gesch&auml;ftsf&uuml;hrer:<br /></span><span style="font-weight: 400;">Jurica Romic<br /></span><span style="font-weight: 400;">Email: jure@talkila.com</span></p>
                                <p>&nbsp;</p>
                                <h2>Arten von verarbeiteten Daten</h2>
                                <ul>
                                <li><span style="font-weight: 400;">Stamm-/Bestandsdaten (Name, Adresse, etc.)</span></li>
                                <li><span style="font-weight: 400;">Kontaktdaten (E-Mail, Telefonnummer, etc.).</span></li>
                                <li><span style="font-weight: 400;">Meta-/Kommunikationsdaten/Nutzungsdaten (IP-Adresse, Betriebssystem, etc.).</span></li>
                                <li><span style="font-weight: 400;">Sonstige, von Ihnen an uns &uuml;bermittelte personenbezogene Daten.</span></li>
                                </ul>
                                <p>&nbsp;</p>
                                <h3>Betroffenenrechte nach DSGVO</h3>
                                <p><span style="font-weight: 400;">Ihnen stehen laut den Bestimmungen der DSGVO grunds&auml;tzlich die folgende Rechte zu:</span></p>
                                <ul>
                                <li style="font-weight: 400;" aria-level="1"><span style="font-weight: 400;">Recht auf Berichtigung (Artikel 16 DSGVO)</span></li>
                                <li style="font-weight: 400;" aria-level="1"><span style="font-weight: 400;">Recht auf L&ouml;schung (&bdquo;Recht auf Vergessenwerden&ldquo;) (Artikel 17 DSGVO)</span></li>
                                <li style="font-weight: 400;" aria-level="1"><span style="font-weight: 400;">Recht auf Einschr&auml;nkung der Verarbeitung (Artikel 18 DSGVO)</span></li>
                                <li style="font-weight: 400;" aria-level="1"><span style="font-weight: 400;">Recht auf Benachrichtigung &ndash; Mitteilungspflicht im Zusammenhang mit der Berichtigung oder L&ouml;schung personenbezogener Daten oder der Einschr&auml;nkung der Verarbeitung (Artikel 19 DSGVO)</span></li>
                                <li style="font-weight: 400;" aria-level="1"><span style="font-weight: 400;">Recht auf Daten&uuml;bertragbarkeit (Artikel 20 DSGVO)</span></li>
                                <li style="font-weight: 400;" aria-level="1"><span style="font-weight: 400;">Widerspruchsrecht (Artikel 21 DSGVO)</span></li>
                                <li style="font-weight: 400;" aria-level="1"><span style="font-weight: 400;">Recht, nicht einer ausschlie&szlig;lich auf einer automatisierten Verarbeitung &mdash; einschlie&szlig;lich Profiling &mdash; beruhenden Entscheidung unterworfen zu werden (Artikel 22 DSGVO)</span></li>
                                </ul>
                                <p><span style="font-weight: 400;">Wenn Sie glauben, dass die Verarbeitung Ihrer Daten gegen das Datenschutzrecht verst&ouml;&szlig;t oder Ihre datenschutzrechtlichen Anspr&uuml;che sonst in einer Weise verletzt worden sind, k&ouml;nnen Sie sich an die</span><a href="https://www.bfdi.bund.de"> <span style="font-weight: 400;">Bundesbeauftragte f&uuml;r den Datenschutz und die Informationsfreiheit (BfDI)</span></a><span style="font-weight: 400;"> wenden.</span></p>
                                <h2><strong>&nbsp;</strong></h2>
                                <h3>Automatische Datenspeicherung</h3>
                                <p><span style="font-weight: 400;">Wenn Sie heutzutage Webseiten besuchen, werden gewisse Informationen automatisch erstellt und gespeichert, so auch auf dieser Webseite.</span></p>
                                <p><span style="font-weight: 400;">Wenn Sie unsere Webseite so wie jetzt gerade besuchen, speichert unser Webserver (Computer auf dem diese Webseite gespeichert ist) automatisch Daten wie</span></p>
                                <ul>
                                <li style="font-weight: 400;" aria-level="1"><span style="font-weight: 400;">die Adresse (URL) der aufgerufenen Webseite</span></li>
                                <li style="font-weight: 400;" aria-level="1"><span style="font-weight: 400;">Browser und Browserversion</span></li>
                                <li style="font-weight: 400;" aria-level="1"><span style="font-weight: 400;">das verwendete Betriebssystem</span></li>
                                <li style="font-weight: 400;" aria-level="1"><span style="font-weight: 400;">die Adresse (URL) der zuvor besuchten Seite (Referrer URL)</span></li>
                                <li style="font-weight: 400;" aria-level="1"><span style="font-weight: 400;">den Hostname und die IP-Adresse des Ger&auml;ts von welchem aus zugegriffen wird</span></li>
                                <li style="font-weight: 400;" aria-level="1"><span style="font-weight: 400;">Datum und Uhrzeit</span></li>
                                </ul>
                                <p><span style="font-weight: 400;">in Dateien (Webserver-Logfiles).</span></p>
                                <p><span style="font-weight: 400;">In der Regel werden Webserver-Logfiles zwei Wochen gespeichert und danach automatisch gel&ouml;scht. Wir geben diese Daten nicht weiter, k&ouml;nnen jedoch nicht ausschlie&szlig;en, dass diese Daten beim Vorliegen von rechtswidrigem Verhalten eingesehen werden.</span></p>
                                <p><span style="font-weight: 400;">&nbsp;</span></p>
                                <h2>Cookies</h2>
                                <p><span style="font-weight: 400;">Unsere Website verwendet HTTP-Cookies um nutzerspezifische Daten zu speichern.</span></p>
                                <p><span style="font-weight: 400;">Im Folgenden erkl&auml;ren wir, was Cookies sind und warum Sie genutzt werden, damit Sie die folgende Datenschutzerkl&auml;rung besser verstehen.</span></p>
                                <h3>Was genau sind Cookies?</h3>
                                <p><span style="font-weight: 400;">Immer wenn Sie durch das Internet surfen, verwenden Sie einen Browser. Bekannte Browser sind beispielsweise Chrome, Safari, Firefox, Internet Explorer und Microsoft Edge. Die meisten Webseiten speichern kleine Text-Dateien in Ihrem Browser. Diese Dateien nennt man Cookies.</span></p>
                                <p><span style="font-weight: 400;">Eines ist nicht von der Hand zu weisen: Cookies sind echt n&uuml;tzliche Helferlein. Fast alle Webseiten verwenden Cookies. Genauer gesprochen sind es HTTP-Cookies, da es auch noch andere Cookies f&uuml;r andere Anwendungsbereiche gibt. HTTP-Cookies sind kleine Dateien, die von unserer Website auf Ihrem Computer gespeichert werden. Diese Cookie-Dateien werden automatisch im Cookie-Ordner, quasi dem &ldquo;Hirn&rdquo; Ihres Browsers, untergebracht. Ein Cookie besteht aus einem Namen und einem Wert. Bei der Definition eines Cookies m&uuml;ssen zus&auml;tzlich ein oder mehrere Attribute angegeben werden.</span></p>
                                <p><span style="font-weight: 400;">Cookies speichern gewisse Nutzerdaten von Ihnen, wie beispielsweise Sprache oder pers&ouml;nliche Seiteneinstellungen. Wenn Sie unsere Seite wieder aufrufen, &uuml;bermittelt Ihr Browser die &bdquo;userbezogenen&ldquo; Informationen an unsere Seite zur&uuml;ck. Dank der Cookies wei&szlig; unsere Website, wer Sie sind und bietet Ihnen Ihre gewohnte Standardeinstellung. In einigen Browsern hat jedes Cookie eine eigene Datei, in anderen wie beispielsweise Firefox sind alle Cookies in einer einzigen Datei gespeichert.</span></p>
                                <p><span style="font-weight: 400;">Es gibt sowohl Erstanbieter Cookies als auch Drittanbieter-Cookies. Erstanbieter-Cookies werden direkt von unserer Seite erstellt, Drittanbieter-Cookies werden von Partner-Webseiten (z.B. Google Analytics) erstellt. Jedes Cookie ist individuell zu bewerten, da jedes Cookie andere Daten speichert. Auch die Ablaufzeit eines Cookies variiert von ein paar Minuten bis hin zu ein paar Jahren. Cookies sind keine Software-Programme und enthalten keine Viren, Trojaner oder andere &bdquo;Sch&auml;dlinge&ldquo;. Cookies k&ouml;nnen auch nicht auf Informationen Ihres PCs zugreifen.</span></p>
                                <p><span style="font-weight: 400;">So k&ouml;nnen zum Beispiel Cookie-Daten aussehen:</span></p>
                                <ul>
                                <li style="font-weight: 400;" aria-level="1"><span style="font-weight: 400;">&nbsp;</span><span style="font-weight: 400;">Name: _ga</span></li>
                                <li style="font-weight: 400;" aria-level="1"><span style="font-weight: 400;">Ablaufzeit: 2 Jahre</span></li>
                                <li style="font-weight: 400;" aria-level="1"><span style="font-weight: 400;">Verwendung: Unterscheidung der Webseitenbesucher</span></li>
                                <li style="font-weight: 400;" aria-level="1"><span style="font-weight: 400;">Beispielhafter Wert: GA1.2.1326744211.152311253188</span></li>
                                </ul>
                                <p><span style="font-weight: 400;">Ein Browser sollte folgende Mindestgr&ouml;&szlig;en unterst&uuml;tzen:</span></p>
                                <ul>
                                <li style="font-weight: 400;" aria-level="1"><span style="font-weight: 400;">Ein Cookie soll mindestens 4096 Bytes enthalten k&ouml;nnen</span></li>
                                <li style="font-weight: 400;" aria-level="1"><span style="font-weight: 400;">Pro Domain sollen mindestens 50 Cookies gespeichert werden k&ouml;nnen</span></li>
                                <li style="font-weight: 400;" aria-level="1"><span style="font-weight: 400;">Insgesamt sollen mindestens 3000 Cookies gespeichert werden k&ouml;nnen</span></li>
                                </ul>
                                <h3>Welche Arten von Cookies gibt es?</h3>
                                <p><span style="font-weight: 400;">Die Frage welche Cookies wir im Speziellen verwenden, h&auml;ngt von den verwendeten Diensten ab und wird in der folgenden Abschnitten der Datenschutzerkl&auml;rung gekl&auml;rt. An dieser Stelle m&ouml;chten wir kurz auf die verschiedenen Arten von HTTP-Cookies eingehen.</span></p>
                                <p><span style="font-weight: 400;">Man kann 4 Arten von Cookies unterscheiden:</span></p>
                                <h4>Unbedingt notwendige Cookies</h4>
                                <p>Diese Cookies sind n&ouml;tig, um grundlegende Funktionen der Website sicherzustellen. Zum Beispiel braucht es diese Cookies, wenn ein User ein Produkt in den Warenkorb legt, dann auf anderen Seiten weitersurft und sp&auml;ter erst zur Kasse geht. Durch diese Cookies wird der Warenkorb nicht gel&ouml;scht, selbst wenn der User sein Browserfenster schlie&szlig;t.</p>
                                <h4>Funktionelle Cookies</h4>
                                <p><span style="font-weight: 400;">Diese Cookies sammeln Infos &uuml;ber das Userverhalten und ob der User etwaige Fehlermeldungen bekommt. Zudem werden mithilfe dieser Cookies auch die Ladezeit und das Verhalten der Website bei verschiedenen Browsern gemessen.</span></p>
                                <h4>Zielorientierte Cookies</h4>
                                <p><span style="font-weight: 400;">Diese Cookies sorgen f&uuml;r eine bessere Nutzerfreundlichkeit. Beispielsweise werden eingegebene Standorte, Schriftgr&ouml;&szlig;en oder Formulardaten gespeichert.</span></p>
                                <h4>Werbe-Cookies</h4>
                                <p><span style="font-weight: 400;">Diese Cookies werden auch Targeting-Cookies genannt. Sie dienen dazu dem User individuell angepasste Werbung zu liefern. Das kann sehr praktisch, aber auch sehr nervig sein.</span></p>
                                <p><span style="font-weight: 400;">&Uuml;blicherweise werden Sie beim erstmaligen Besuch einer Webseite gefragt, welche dieser Cookiearten Sie zulassen m&ouml;chten. Und nat&uuml;rlich wird diese Entscheidung auch in einem Cookie gespeichert.</span></p>
                                <p>Wie kann ich Cookies l&ouml;schen?</p>
                                <p><span style="font-weight: 400;">Wie und ob Sie Cookies verwenden wollen, entscheiden Sie selbst. Unabh&auml;ngig von welchem Service oder welcher Website die Cookies stammen, haben Sie immer die M&ouml;glichkeit Cookies zu l&ouml;schen, nur teilweise zuzulassen oder zu deaktivieren. Zum Beispiel k&ouml;nnen Sie Cookies von Drittanbietern blockieren, aber alle anderen Cookies zulassen.</span></p>
                                <p><span style="font-weight: 400;">Wenn Sie feststellen m&ouml;chten, welche Cookies in Ihrem Browser gespeichert wurden, wenn Sie Cookie-Einstellungen &auml;ndern oder l&ouml;schen wollen, k&ouml;nnen Sie dies in Ihren Browser-Einstellungen finden:</span></p>
                                <p><a href="https://support.google.com/chrome/answer/95647?tid=311253188"><span style="font-weight: 400;">Chrome: Cookies in Chrome l&ouml;schen, aktivieren und verwalten</span></a></p>
                                <p><a href="https://support.apple.com/de-at/guide/safari/sfri11471/mac?tid=311253188"><span style="font-weight: 400;">Safari: Verwalten von Cookies und Websitedaten mit Safari</span></a></p>
                                <p><a href="https://support.mozilla.org/de/kb/cookies-und-website-daten-in-firefox-loschen?tid=311253188"><span style="font-weight: 400;">Firefox: Cookies l&ouml;schen, um Daten zu entfernen, die Websites auf Ihrem Computer abgelegt haben</span></a></p>
                                <p><a href="https://support.microsoft.com/de-at/help/17442/windows-internet-explorer-delete-manage-cookies?tid=311253188"><span style="font-weight: 400;">Internet Explorer: L&ouml;schen und Verwalten von Cookies</span></a></p>
                                <p><a href="https://support.microsoft.com/de-at/help/4027947/windows-delete-cookies?tid=311253188"><span style="font-weight: 400;">Microsoft Edge: L&ouml;schen und Verwalten von Cookies</span></a></p>
                                <p><span style="font-weight: 400;">Falls Sie grunds&auml;tzlich keine Cookies haben wollen, k&ouml;nnen Sie Ihren Browser so einrichten, dass er Sie immer informiert, wenn ein Cookie gesetzt werden soll. So k&ouml;nnen Sie bei jedem einzelnen Cookie entscheiden, ob Sie das Cookie erlauben oder nicht. Die Vorgangsweise ist je nach Browser verschieden. Am besten ist es Sie suchen die Anleitung in Google mit dem Suchbegriff &ldquo;Cookies l&ouml;schen Chrome&rdquo; oder &ldquo;Cookies deaktivieren Chrome&rdquo; im Falle eines Chrome Browsers oder tauschen das Wort &ldquo;Chrome&rdquo; gegen den Namen Ihres Browsers, z.B. Edge, Firefox, Safari aus.</span></p>
                                <h4>Wie sieht es mit meinem Datenschutz aus?</h4>
                                <p><span style="font-weight: 400;">Seit 2009 gibt es die sogenannten &bdquo;Cookie-Richtlinien&ldquo;. Darin ist festgehalten, dass das Speichern von Cookies eine Einwilligung von Ihnen verlangt. Innerhalb der EU-L&auml;nder gibt es allerdings noch sehr unterschiedliche Reaktionen auf diese Richtlinien. In Deutschland wurden die Cookie-Richtlinien nicht als nationales Recht umgesetzt. Stattdessen erfolgte die Umsetzung dieser Richtlinie weitgehend in &sect; 15 Abs.3 des Telemediengesetzes (TMG).</span></p>
                                <p><span style="font-weight: 400;">Wenn Sie mehr &uuml;ber Cookies wissen m&ouml;chten und technischen Dokumentationen nicht scheuen, empfehlen wir </span><a href="https://tools.ietf.org/html/rfc6265"><span style="font-weight: 400;">https://tools.ietf.org/html/rfc6265</span></a><span style="font-weight: 400;">, dem Request for Comments der Internet Engineering Task Force (IETF) namens &ldquo;HTTP State Management Mechanism&rdquo;.</span></p>
                                <h4>Speicherung pers&ouml;nlicher Daten</h4>
                                <p><span style="font-weight: 400;">Pers&ouml;nliche Daten, die Sie uns auf dieser Website elektronisch &uuml;bermitteln, wie zum Beispiel Name, E-Mail-Adresse, Adresse oder andere pers&ouml;nlichen Angaben im Rahmen der &Uuml;bermittlung eines Formulars oder Kommentaren im Blog, werden von uns gemeinsam mit dem Zeitpunkt und der IP-Adresse nur zum jeweils angegebenen Zweck verwendet, sicher verwahrt und nicht an Dritte weitergegeben.</span></p>
                                <p><span style="font-weight: 400;">Wir nutzen Ihre pers&ouml;nlichen Daten somit nur f&uuml;r die Kommunikation mit jenen Besuchern, die Kontakt ausdr&uuml;cklich w&uuml;nschen und f&uuml;r die Abwicklung der auf dieser Webseite angebotenen Dienstleistungen und Produkte. Wir geben Ihre pers&ouml;nlichen Daten ohne Zustimmung nicht weiter, k&ouml;nnen jedoch nicht ausschlie&szlig;en, dass diese Daten beim Vorliegen von rechtswidrigem Verhalten eingesehen werden.</span></p>
                                <p><span style="font-weight: 400;">Wenn Sie uns pers&ouml;nliche Daten per E-Mail schicken &ndash; somit abseits dieser Webseite &ndash; k&ouml;nnen wir keine sichere &Uuml;bertragung und den Schutz Ihrer Daten garantieren. Wir empfehlen Ihnen, vertrauliche Daten niemals unverschl&uuml;sselt per E-Mail zu &uuml;bermitteln.</span></p>
                                <p><span style="font-weight: 400;">Die Rechtsgrundlage besteht nach</span><a href="https://eur-lex.europa.eu/legal-content/DE/TXT/HTML/?uri=CELEX:32016R0679&amp;from=DE&amp;tid=311253188"> <span style="font-weight: 400;">Artikel 6&nbsp; Absatz 1 a DSGVO</span></a><span style="font-weight: 400;"> (Rechtm&auml;&szlig;igkeit der Verarbeitung) darin, dass Sie uns die Einwilligung zur Verarbeitung der von Ihnen eingegebenen Daten geben. Sie k&ouml;nnen diesen Einwilligung jederzeit widerrufen &ndash; eine formlose E-Mail reicht aus, Sie finden unsere Kontaktdaten im Impressum.</span></p>
                                <h4>Auswertung des Besucherverhaltens</h4>
                                <p><span style="font-weight: 400;">In der folgenden Datenschutzerkl&auml;rung informieren wir Sie dar&uuml;ber, ob und wie wir Daten Ihres Besuchs dieser Website auswerten. Die Auswertung der gesammelten Daten erfolgt in der Regel anonym und wir k&ouml;nnen von Ihrem Verhalten auf dieser Website nicht auf Ihre Person schlie&szlig;en.</span></p>
                                <p><span style="font-weight: 400;">Mehr &uuml;ber M&ouml;glichkeiten dieser Auswertung der Besuchsdaten zu widersprechen erfahren Sie in der folgenden Datenschutzerkl&auml;rung.</span></p>
                                <h3>TLS-Verschl&uuml;sselung mit https</h3>
                                <p><span style="font-weight: 400;">Wir verwenden https um Daten abh&ouml;rsicher im Internet zu &uuml;bertragen (Datenschutz durch Technikgestaltung</span><a href="https://eur-lex.europa.eu/legal-content/DE/TXT/HTML/?uri=CELEX:32016R0679&amp;from=DE&amp;tid=311253188"> <span style="font-weight: 400;">Artikel 25 Absatz 1 DSGVO</span></a><span style="font-weight: 400;">). Durch den Einsatz von TLS (Transport Layer Security), einem Verschl&uuml;sselungsprotokoll zur sicheren Daten&uuml;bertragung im Internet k&ouml;nnen wir den Schutz vertraulicher Daten sicherstellen. Sie erkennen die Benutzung dieser Absicherung der Daten&uuml;bertragung am kleinen Schlo&szlig;symbol links oben im Browser und der Verwendung des Schemas https (anstatt http) als Teil unserer Internetadresse.</span></p>
                                <p><span style="font-weight: 400;">&nbsp;</span></p>
                                <h3>Google Analytics Datenschutzerkl&auml;rung</h3>
                                <p><span style="font-weight: 400;">Wir verwenden auf unserer Website das Analyse-Tracking Tool Google Analytics (GA) des amerikanischen Unternehmens Google Inc. F&uuml;r den europ&auml;ischen Raum ist das Unternehmen Google Ireland Limited (Gordon House, Barrow Street Dublin 4, Irland) f&uuml;r alle Google-Dienste verantwortlich. Google Analytics sammelt Daten &uuml;ber Ihre Handlungen auf unserer Website. Wenn Sie beispielsweise einen Link anklicken, wird diese Aktion in einem Cookie gespeichert und an Google Analytics versandt. Mithilfe der Berichte, die wir von Google Analytics erhalten, k&ouml;nnen wir unsere Website und unser Service besser an Ihre W&uuml;nsche anpassen. Im Folgenden gehen wir n&auml;her auf das Tracking Tool ein und informieren Sie vor allem dar&uuml;ber, welche Daten gespeichert werden und wie Sie das verhindern k&ouml;nnen.</span></p>
                                <h4>Was ist Google Analytics?</h4>
                                <p><span style="font-weight: 400;">Google Analytics ist ein Trackingtool, das der Datenverkehrsanalyse unserer Website dient. Damit Google Analytics funktioniert, wird ein Tracking-Code in den Code unserer Website eingebaut. Wenn Sie unsere Website besuchen, zeichnet dieser Code verschiedene Handlungen auf, die Sie auf unserer Website ausf&uuml;hren. Sobald Sie unsere Website verlassen, werden diese Daten an die Google-Analytics-Server gesendet und dort gespeichert.</span></p>
                                <p><span style="font-weight: 400;">Google verarbeitet die Daten und wir bekommen Berichte &uuml;ber Ihr Userverhalten. Dabei kann es sich unter anderem um folgende Berichte handeln:</span></p>
                                <ul>
                                <li style="font-weight: 400;" aria-level="1"><span style="font-weight: 400;">Zielgruppenberichte: &Uuml;ber Zielgruppenberichte lernen wir unsere User besser kennen und wissen genauer, wer sich f&uuml;r unser Service interessiert.</span></li>
                                <li style="font-weight: 400;" aria-level="1"><span style="font-weight: 400;">Anzeigeberichte: Durch Anzeigeberichte k&ouml;nnen wir unsere Onlinewerbung leichter analysieren und verbessern.</span></li>
                                <li style="font-weight: 400;" aria-level="1"><span style="font-weight: 400;">Akquisitionsberichte: Akquisitionsberichte geben uns hilfreiche Informationen dar&uuml;ber, wie wir mehr Menschen f&uuml;r unser Service begeistern k&ouml;nnen.</span></li>
                                <li style="font-weight: 400;" aria-level="1"><span style="font-weight: 400;">Verhaltensberichte: Hier erfahren wir, wie Sie mit unserer Website interagieren. Wir k&ouml;nnen nachvollziehen welchen Weg Sie auf unserer Seite zur&uuml;cklegen und welche Links Sie anklicken.</span></li>
                                <li style="font-weight: 400;" aria-level="1"><span style="font-weight: 400;">Conversionsberichte: Conversion nennt man einen Vorgang, bei dem Sie aufgrund einer Marketing-Botschaft eine gew&uuml;nschte Handlung ausf&uuml;hren. Zum Beispiel, wenn Sie von einem reinen Websitebesucher zu einem K&auml;ufer oder Newsletter-Abonnent werden. Mithilfe dieser Berichte erfahren wir mehr dar&uuml;ber, wie unsere Marketing-Ma&szlig;nahmen bei Ihnen ankommen. So wollen wir unsere Conversionrate steigern.</span></li>
                                <li style="font-weight: 400;" aria-level="1"><span style="font-weight: 400;">Echtzeitberichte: Hier erfahren wir immer sofort, was gerade auf unserer Website passiert. Zum Beispiel sehen wir wie viele User gerade diesen Text lesen.</span></li>
                                </ul>
                                <h4>Warum verwenden wir Google Analytics auf unserer Webseite?</h4>
                                <p><span style="font-weight: 400;">Unser Ziel mit dieser Website ist klar: Wir wollen Ihnen das bestm&ouml;gliche Service bieten. Die Statistiken und Daten von Google Analytics helfen uns dieses Ziel zu erreichen.</span></p>
                                <p><span style="font-weight: 400;">Die statistisch ausgewerteten Daten zeigen uns ein klares Bild von den St&auml;rken und Schw&auml;chen unserer Website. Einerseits k&ouml;nnen wir unsere Seite so optimieren, dass sie von interessierten Menschen auf Google leichter gefunden wird. Andererseits helfen uns die Daten, Sie als Besucher besser zu verstehen. Wir wissen somit sehr genau, was wir an unserer Website verbessern m&uuml;ssen, um Ihnen das bestm&ouml;gliche Service zu bieten. Die Daten dienen uns auch, unsere Werbe- und Marketing-Ma&szlig;nahmen individueller und kosteng&uuml;nstiger durchzuf&uuml;hren. Schlie&szlig;lich macht es nur Sinn, unsere Produkte und Dienstleistungen Menschen zu zeigen, die sich daf&uuml;r interessieren.</span></p>
                                <h4>Welche Daten werden von Google Analytics gespeichert?</h4>
                                <p><span style="font-weight: 400;">Google Analytics erstellt mithilfe eines Tracking-Codes eine zuf&auml;llige, eindeutige ID, die mit Ihrem Browser-Cookie verbunden ist. So erkennt Sie Google Analytics als neuen User. Wenn Sie das n&auml;chste Mal unsere Seite besuchen, werden Sie als &bdquo;wiederkehrender&ldquo; User erkannt. Alle gesammelten Daten werden gemeinsam mit dieser User-ID gespeichert. So ist es &uuml;berhaupt erst m&ouml;glich pseudonyme Userprofile auszuwerten.</span></p>
                                <p><span style="font-weight: 400;">Durch Kennzeichnungen wie Cookies und App-Instanz-IDs werden Ihre Interaktionen auf unserer Website gemessen. Interaktionen sind alle Arten von Handlungen, die Sie auf unserer Website ausf&uuml;hren. Wenn Sie auch andere Google-Systeme (wie z.B. ein Google-Konto) n&uuml;tzen, k&ouml;nnen &uuml;ber Google Analytics generierte Daten mit Drittanbieter-Cookies verkn&uuml;pft werden. Google gibt keine Google Analytics-Daten weiter, au&szlig;er wir als Websitebetreiber genehmigen das. Zu Ausnahmen kann es kommen, wenn es gesetzlich erforderlich ist.</span></p>
                                <p><span style="font-weight: 400;">Folgende Cookies werden von Google Analytics verwendet:</span></p>
                                <p><strong>Name:</strong><span style="font-weight: 400;"> _ga</span></p>
                                <p><strong>Wert: </strong><span style="font-weight: 400;">2.1326744211.152311253188-5</span></p>
                                <p><strong>Verwendungszweck:</strong><span style="font-weight: 400;"> Standardm&auml;&szlig;ig verwendet analytics.js das Cookie _ga, um die User-ID zu speichern. Grunds&auml;tzlich dient es zur Unterscheidung der Webseitenbesucher.</span></p>
                                <p><strong>Ablaufdatum:</strong><span style="font-weight: 400;"> nach 2 Jahren</span></p>
                                <p><strong>Name:</strong><span style="font-weight: 400;"> _gid</span></p>
                                <p><strong>Wert: </strong><span style="font-weight: 400;">2.1687193234.152311253188-1</span></p>
                                <p><strong>Verwendungszweck:</strong><span style="font-weight: 400;"> Das Cookie dient auch zur Unterscheidung der Webseitenbesucher.</span></p>
                                <p><strong>Ablaufdatum:</strong><span style="font-weight: 400;"> nach 24 Stunden</span></p>
                                <p><strong>Name:</strong><span style="font-weight: 400;"> _gat_gtag_UA_&lt;property-id&gt;</span></p>
                                <p><strong>Wert:</strong><span style="font-weight: 400;"> 1</span></p>
                                <p><strong>Verwendungszweck:</strong><span style="font-weight: 400;"> Wird zum Senken der Anforderungsrate verwendet. Wenn Google Analytics &uuml;ber den Google Tag Manager bereitgestellt wird, erh&auml;lt dieser Cookie den Namen _dc_gtm_ &lt;property-id&gt;.</span></p>
                                <p><strong>Ablaufdatum: </strong><span style="font-weight: 400;">nach 1 Minute</span></p>
                                <p><strong>Name:</strong><span style="font-weight: 400;"> AMP_TOKEN</span></p>
                                <p><strong>Wert:</strong><span style="font-weight: 400;"> keine Angaben</span></p>
                                <p><strong>Verwendungszweck:</strong><span style="font-weight: 400;"> Das Cookie hat einen Token, mit dem eine User ID vom AMP-Client-ID-Dienst abgerufen werden kann. Andere m&ouml;gliche Werte weisen auf eine Abmeldung, eine Anfrage oder einen Fehler hin.</span></p>
                                <p><strong>Ablaufdatum:</strong><span style="font-weight: 400;"> nach 30 Sekunden bis zu einem Jahr</span></p>
                                <p><strong>Name:</strong><span style="font-weight: 400;"> __utma</span></p>
                                <p><strong>Wert: </strong><span style="font-weight: 400;">1564498958.1564498958.1564498958.1</span></p>
                                <p><strong>Verwendungszweck:</strong><span style="font-weight: 400;"> Mit diesem Cookie kann man Ihr Verhalten auf der Website verfolgen und die Leistung messen. Das Cookie wird jedes Mal aktualisiert, wenn Informationen an Google Analytics gesendet werden.</span></p>
                                <p><strong>Ablaufdatum:</strong><span style="font-weight: 400;"> nach 2 Jahren</span></p>
                                <p><strong>Name:</strong><span style="font-weight: 400;"> __utmt</span></p>
                                <p><strong>Wert:</strong><span style="font-weight: 400;"> 1</span></p>
                                <p><strong>Verwendungszweck:</strong><span style="font-weight: 400;"> Das Cookie wird wie _gat_gtag_UA_&lt;property-id&gt; zum Drosseln der Anforderungsrate verwendet.</span></p>
                                <p><strong>Ablaufdatum:</strong><span style="font-weight: 400;"> nach 10 Minuten</span></p>
                                <p><strong>Name:</strong><span style="font-weight: 400;"> __utmb</span></p>
                                <p><strong>Wert: </strong><span style="font-weight: 400;">3.10.1564498958</span></p>
                                <p><strong>Verwendungszweck:</strong><span style="font-weight: 400;"> Dieses Cookie wird verwendet, um neue Sitzungen zu bestimmen. Es wird jedes Mal aktualisiert, wenn neue Daten bzw. Infos an Google Analytics gesendet werden.</span></p>
                                <p><strong>Ablaufdatum:</strong><span style="font-weight: 400;"> nach 30 Minuten</span></p>
                                <p><strong>Name:</strong><span style="font-weight: 400;"> __utmc</span></p>
                                <p><strong>Wert:</strong><span style="font-weight: 400;"> 167421564</span></p>
                                <p><strong>Verwendungszweck:</strong><span style="font-weight: 400;"> Dieses Cookie wird verwendet, um neue Sitzungen f&uuml;r wiederkehrende Besucher festzulegen. Dabei handelt es sich um ein Session-Cookie, und es wird nur solange gespeichert, bis Sie den Browser wieder schlie&szlig;en.</span></p>
                                <p><strong>Ablaufdatum:</strong><span style="font-weight: 400;"> Nach Schlie&szlig;ung des Browsers</span></p>
                                <p><strong>Name:</strong><span style="font-weight: 400;"> __utmz</span></p>
                                <p><strong>Wert:</strong><span style="font-weight: 400;"> m|utmccn=(referral)|utmcmd=referral|utmcct=/</span></p>
                                <p><strong>Verwendungszweck:</strong><span style="font-weight: 400;"> Das Cookie wird verwendet, um die Quelle des Besucheraufkommens auf unserer Website zu identifizieren. Das hei&szlig;t, das Cookie speichert, von wo Sie auf unsere Website gekommen sind. Das kann eine andere Seite bzw. eine Werbeschaltung gewesen sein.</span></p>
                                <p><strong>Ablaufdatum:</strong><span style="font-weight: 400;"> nach 6 Monaten</span></p>
                                <p><strong>Name:</strong><span style="font-weight: 400;"> __utmv</span></p>
                                <p><strong>Wert:</strong><span style="font-weight: 400;"> keine Angabe</span></p>
                                <p><strong>Verwendungszweck:</strong><span style="font-weight: 400;"> Das Cookie wird verwendet, um benutzerdefinierte Userdaten zu speichern. Es wird immer aktualisiert, wenn Informationen an Google Analytics gesendet werden.</span></p>
                                <p><strong>Ablaufdatum:</strong><span style="font-weight: 400;"> nach 2 Jahren</span></p>
                                <p><strong>Anmerkung:</strong><span style="font-weight: 400;"> Diese Aufz&auml;hlung kann keinen Anspruch auf Vollst&auml;ndigkeit erheben, da Google die Wahl seiner Cookies immer wieder ver&auml;ndert.</span></p>
                                <p><span style="font-weight: 400;">Hier zeigen wir Ihnen einen &Uuml;berblick &uuml;ber die wichtigsten Daten, die mit Google Analytics erhoben werden:</span></p>
                                <p><strong>Heatmaps:</strong><span style="font-weight: 400;"> Google legt sogenannte Heatmaps an. &Uuml;ber Heatmaps sieht man genau jene Bereiche, die Sie anklicken. So bekommen wir Informationen, wo Sie auf unserer Seite &bdquo;unterwegs&ldquo; sind.</span></p>
                                <p><strong>Sitzungsdauer:</strong><span style="font-weight: 400;"> Als Sitzungsdauer bezeichnet Google die Zeit, die Sie auf unserer Seite verbringen, ohne die Seite zu verlassen. Wenn Sie 20 Minuten inaktiv waren, endet die Sitzung automatisch.</span></p>
                                <p><strong>Absprungrate</strong><span style="font-weight: 400;"> (engl. Bouncerate): Von einem Absprung ist die Rede, wenn Sie auf unserer Website nur eine Seite ansehen und dann unsere Website wieder verlassen.</span></p>
                                <p><strong>Kontoerstellung:</strong><span style="font-weight: 400;"> Wenn Sie auf unserer Website ein Konto erstellen bzw. eine Bestellung machen, erhebt Google Analytics diese Daten.</span></p>
                                <p><strong>IP-Adresse:</strong><span style="font-weight: 400;"> Die IP-Adresse wird nur in gek&uuml;rzter Form dargestellt, damit keine eindeutige Zuordnung m&ouml;glich ist.</span></p>
                                <p><strong>Standort:</strong><span style="font-weight: 400;"> &Uuml;ber die IP-Adresse kann das Land und Ihr ungef&auml;hrer Standort bestimmt werden. Diesen Vorgang bezeichnet man auch als IP- Standortbestimmung.</span></p>
                                <p><strong>Technische Informationen:</strong><span style="font-weight: 400;"> Zu den technischen Informationen z&auml;hlen unter anderem Ihr Browsertyp, Ihr Internetanbieter oder Ihre Bildschirmaufl&ouml;sung.</span></p>
                                <p><strong>Herkunftsquelle:</strong><span style="font-weight: 400;"> Google Analytics beziehungsweise uns, interessiert nat&uuml;rlich auch &uuml;ber welche Website oder welche Werbung Sie auf unsere Seite gekommen sind.</span></p>
                                <p><span style="font-weight: 400;">Weitere Daten sind Kontaktdaten, etwaige Bewertungen, das Abspielen von Medien (z.B., wenn Sie ein Video &uuml;ber unsere Seite abspielen), das Teilen von Inhalten &uuml;ber Social Media oder das Hinzuf&uuml;gen zu Ihren Favoriten. Die Aufz&auml;hlung hat keinen Vollst&auml;ndigkeitsanspruch und dient nur zu einer allgemeinen Orientierung der Datenspeicherung durch Google Analytics.</span></p>
                                <h4><strong>Wie lange und wo werden die Daten gespeichert?</strong></h4>
                                <p><span style="font-weight: 400;">Google hat Ihre Server auf der ganzen Welt verteilt. Die meisten Server befinden sich in Amerika und folglich werden Ihre Daten meist auf amerikanischen Servern gespeichert. Hier k&ouml;nnen Sie genau nachlesen wo sich die Google-Rechenzentren befinden:</span><a href="https://www.google.com/about/datacenters/inside/locations/?hl=de"> <span style="font-weight: 400;">https://www.google.com/about/datacenters/inside/locations/?hl=de</span></a></p>
                                <p><span style="font-weight: 400;">Ihre Daten werden auf verschiedenen physischen Datentr&auml;gern verteilt. Das hat den Vorteil, dass die Daten schneller abrufbar sind und vor Manipulation besser gesch&uuml;tzt sind. In jedem Google-Rechenzentrum gibt es entsprechende Notfallprogramme f&uuml;r Ihre Daten. Wenn beispielsweise die Hardware bei Google ausf&auml;llt oder Naturkatastrophen Server lahmlegen, bleibt das Risiko einer Dienstunterbrechung bei Google dennoch gering.</span></p>
                                <p><span style="font-weight: 400;">Standardisiert ist bei Google Analytics eine Aufbewahrungsdauer Ihrer Userdaten von 26 Monaten eingestellt. Dann werden Ihre Userdaten gel&ouml;scht. Allerdings haben wir die M&ouml;glichkeit, die Aufbewahrungsdauer von Nutzdaten selbst zu w&auml;hlen. Daf&uuml;r stehen uns f&uuml;nf Varianten zur Verf&uuml;gung:</span></p>
                                <ul>
                                <li style="font-weight: 400;" aria-level="1"><span style="font-weight: 400;">L&ouml;schung nach 14 Monaten</span></li>
                                <li style="font-weight: 400;" aria-level="1"><span style="font-weight: 400;">L&ouml;schung nach 26 Monaten</span></li>
                                <li style="font-weight: 400;" aria-level="1"><span style="font-weight: 400;">L&ouml;schung nach 38 Monaten</span></li>
                                <li style="font-weight: 400;" aria-level="1"><span style="font-weight: 400;">L&ouml;schung nach 50 Monaten</span></li>
                                <li style="font-weight: 400;" aria-level="1"><span style="font-weight: 400;">Keine automatische L&ouml;schung</span></li>
                                </ul>
                                <p><span style="font-weight: 400;">Wenn der festgelegte Zeitraum abgelaufen ist, werden einmal im Monat die Daten gel&ouml;scht. Diese Aufbewahrungsdauer gilt f&uuml;r Ihre Daten, die mit Cookies, Usererkennung und Werbe-IDs (z.B. Cookies der DoubleClick-Domain) verkn&uuml;pft sind. Berichtergebnisse basieren auf aggregierten Daten und werden unabh&auml;ngig von Nutzerdaten gespeichert. Aggregierte Daten sind eine Zusammenschmelzung von Einzeldaten zu einer gr&ouml;&szlig;eren Einheit.</span></p>
                                <h4>Wie kann ich meine Daten l&ouml;schen bzw. die Datenspeicherung verhindern?</h4>
                                <p><span style="font-weight: 400;">Nach dem Datenschutzrecht der Europ&auml;ischen Union haben Sie das Recht, Auskunft &uuml;ber Ihre Daten zu erhalten, sie zu aktualisieren, zu l&ouml;schen oder einzuschr&auml;nken. Mithilfe des Browser-Add-ons zur Deaktivierung von Google Analytics-JavaScript (ga.js, analytics.js, dc.js) verhindern Sie, dass Google Analytics Ihre Daten verwendet. Das Browser-Add-on k&ouml;nnen Sie unter</span><a href="https://tools.google.com/dlpage/gaoptout?hl=de"> <span style="font-weight: 400;">https://tools.google.com/dlpage/gaoptout?hl=de</span></a><span style="font-weight: 400;"> runterladen und installieren. Beachten Sie bitte, dass durch dieses Add-on nur die Datenerhebung durch Google Analytics deaktiviert wird.</span></p>
                                <p><span style="font-weight: 400;">Falls Sie grunds&auml;tzlich Cookies (unabh&auml;ngig von Google Analytics) deaktivieren, l&ouml;schen oder verwalten wollen, gibt es f&uuml;r jeden Browser eine eigene Anleitung:</span></p>
                                <p><a href="https://support.google.com/chrome/answer/95647?tid=311253188"><span style="font-weight: 400;">Chrome: Cookies in Chrome l&ouml;schen, aktivieren und verwalten</span></a></p>
                                <p><a href="https://support.apple.com/de-at/guide/safari/sfri11471/mac?tid=311253188"><span style="font-weight: 400;">Safari: Verwalten von Cookies und Websitedaten mit Safari</span></a></p>
                                <p><a href="https://support.mozilla.org/de/kb/cookies-und-website-daten-in-firefox-loschen?tid=311253188"><span style="font-weight: 400;">Firefox: Cookies l&ouml;schen, um Daten zu entfernen, die Websites auf Ihrem Computer abgelegt haben</span></a></p>
                                <p><a href="https://support.microsoft.com/de-at/help/17442/windows-internet-explorer-delete-manage-cookies?tid=311253188"><span style="font-weight: 400;">Internet Explorer: L&ouml;schen und Verwalten von Cookies</span></a></p>
                                <p><a href="https://support.microsoft.com/de-at/help/4027947/windows-delete-cookies?tid=311253188"><span style="font-weight: 400;">Microsoft Edge: L&ouml;schen und Verwalten von Cookies</span></a></p>
                                <p><span style="font-weight: 400;">Google Analytics ist aktiver Teilnehmer beim EU-U.S. Privacy Shield Framework, wodurch der korrekte und sichere Datentransfer pers&ouml;nlicher Daten geregelt wird. Mehr Informationen dazu finden Sie auf</span><a href="https://www.privacyshield.gov/participant?id=a2zt000000001L5AAI"> <span style="font-weight: 400;">https://www.privacyshield.gov/participant?id=a2zt000000001L5AAI&amp;tid=311253188</span></a><span style="font-weight: 400;">. Wir hoffen wir konnten Ihnen die wichtigsten Informationen rund um die Datenverarbeitung von Google Analytics n&auml;herbringen. Wenn Sie mehr &uuml;ber den Tracking-Dienst erfahren wollen, empfehlen wir diese beiden Links:</span><a href="http://www.google.com/analytics/terms/de.html"> <span style="font-weight: 400;">http://www.google.com/analytics/terms/de.html</span></a><span style="font-weight: 400;"> und</span><a href="https://support.google.com/analytics/answer/6004245?hl=de"> <span style="font-weight: 400;">https://support.google.com/analytics/answer/6004245?hl=de</span></a><span style="font-weight: 400;">.</span></p>
                                <h2>Google Analytics IP-Anonymisierung</h2>
                                <p><span style="font-weight: 400;">Wir haben auf dieser Webseite die IP-Adressen-Anonymisierung von Google Analytics implementiert. Diese Funktion wurde von Google entwickelt, damit diese Webseite die geltenden Datenschutzbestimmungen und Empfehlungen der lokalen Datenschutzbeh&ouml;rden einhalten kann, wenn diese eine Speicherung der vollst&auml;ndigen IP-Adresse untersagen. Die Anonymisierung bzw. Maskierung der IP findet statt, sobald die IP-Adressen im Google Analytics-Datenerfassungsnetzwerk eintreffen und bevor eine Speicherung oder Verarbeitung der Daten stattfindet.</span></p>
                                <p><span style="font-weight: 400;">Mehr Informationen zur IP-Anonymisierung finden Sie auf </span><a href="https://support.google.com/analytics/answer/2763052?hl=de"><span style="font-weight: 400;">https://support.google.com/analytics/answer/2763052?hl=de</span></a><span style="font-weight: 400;">.</span></p>
                                <h2>Google Analytics Berichte zu demografischen Merkmalen und Interessen</h2>
                                <p><span style="font-weight: 400;">Wir haben in Google Analytics die Funktionen f&uuml;r Werbeberichte eingeschaltet. Die Berichte zu demografischen Merkmalen und Interessen enthalten Angaben zu Alter, Geschlecht und Interessen. Damit k&ouml;nnen wir uns &ndash; ohne diese Daten einzelnen Personen zuordnen zu k&ouml;nnen &ndash; ein besseres Bild von unseren Nutzern machen. Mehr &uuml;ber die Werbefunktionen erfahren Sie</span><a href="https://support.google.com/analytics/answer/3450482?hl=de_AT&amp;utm_id=ad"> <span style="font-weight: 400;">auf https://support.google.com/analytics/answer/3450482?hl=de_AT&amp;utm_id=ad</span></a><span style="font-weight: 400;">.</span></p>
                                <p><span style="font-weight: 400;">Sie k&ouml;nnen die Nutzung der Aktivit&auml;ten und Informationen Ihres Google Kontos unter &ldquo;Einstellungen f&uuml;r Werbung&rdquo; auf</span><a href="https://adssettings.google.com/authenticated"> <span style="font-weight: 400;">https://adssettings.google.com/authenticated</span></a><span style="font-weight: 400;"> per Checkbox beenden.</span></p>
                                <h2>Google Analytics Zusatz zur Datenverarbeitung</h2>
                                <p><span style="font-weight: 400;">Wir haben mit Google einen Direktkundenvertrag zur Verwendung von Google Analytics abgeschlossen, indem wir den &ldquo;Zusatz zur Datenverarbeitung&rdquo; in Google Analytics akzeptiert haben.</span></p>
                                <p><span style="font-weight: 400;">Mehr &uuml;ber den Zusatz zur Datenverarbeitung f&uuml;r Google Analytics finden Sie hier:</span><a href="https://support.google.com/analytics/answer/3379636?hl=de&amp;utm_id=ad"> <span style="font-weight: 400;">https://support.google.com/analytics/answer/3379636?hl=de&amp;utm_id=ad</span></a></p>
                                <h2>Facebook-Pixel Datenschutzerkl&auml;rung</h2>
                                <p><span style="font-weight: 400;">Wir verwenden auf unserer Webseite das Facebook-Pixel von Facebook. Daf&uuml;r haben wir einen Code auf unserer Webseite implementiert. Der Facebook-Pixel ist ein Ausschnitt aus JavaScript-Code, der eine Ansammlung von Funktionen l&auml;dt, mit denen Facebook Ihre Userhandlungen verfolgen kann, sofern Sie &uuml;ber Facebook-Ads auf unsere Webseite gekommen sind. Wenn Sie beispielsweise ein Produkt auf unserer Webseite erwerben, wird das Facebook-Pixel ausgel&ouml;st und speichert Ihre Handlungen auf unserer Webseite in einem oder mehreren Cookies. Diese Cookies erm&ouml;glichen es Facebook Ihre Userdaten (Kundendaten wie IP-Adresse, User-ID) mit den Daten Ihres Facebook-Kontos abzugleichen. Dann l&ouml;scht Facebook diese Daten wieder. Die erhobenen Daten sind f&uuml;r uns anonym und nicht einsehbar und werden nur im Rahmen von Werbeanzeigenschaltungen nutzbar. Wenn Sie selbst Facebook-User sind und angemeldet sind, wird der Besuch unserer Webseite automatisch Ihrem Facebook-Benutzerkonto zugeordnet.</span></p>
                                <p><span style="font-weight: 400;">Wir wollen unsere Dienstleistungen bzw. Produkte nur jenen Menschen zeigen, die sich auch wirklich daf&uuml;r interessieren. Mithilfe von Facebook-Pixel k&ouml;nnen unsere Werbema&szlig;nahmen besser auf Ihre W&uuml;nsche und Interessen abgestimmt werden. So bekommen Facebook-User (sofern sie personalisierte Werbung erlaubt haben) passende Werbung zu sehen. Weiters verwendet Facebook die erhobenen Daten zu Analysezwecken und eigenen Werbeanzeigen.</span></p>
                                <p><span style="font-weight: 400;">Im Folgenden zeigen wir Ihnen jene Cookies, die durch das Einbinden von Facebook-Pixel auf einer Testseite gesetzt wurden. Bitte beachten Sie, dass dies nur Beispiel-Cookies sind. Je nach Interaktion auf unserer Webseite werden unterschiedliche Cookies gesetzt.</span></p>
                                <p><strong>Name:</strong><span style="font-weight: 400;"> _fbp</span></p>
                                <p><strong>Wert:</strong><span style="font-weight: 400;"> fb.1.1568287647279.257405483-6311253188-7</span></p>
                                <p><strong>Verwendungszweck:</strong><span style="font-weight: 400;"> Dieses Cookie verwendet Facebook, um Werbeprodukte anzuzeigen.</span></p>
                                <p><strong>Ablaufdatum:</strong><span style="font-weight: 400;"> nach 3 Monaten</span></p>
                                <p><strong>Name:</strong><span style="font-weight: 400;"> fr</span></p>
                                <p><strong>Wert:</strong><span style="font-weight: 400;"> 0aPf312HOS5Pboo2r..Bdeiuf&hellip;1.0.Bdeiuf.</span></p>
                                <p><strong>Verwendungszweck:</strong><span style="font-weight: 400;"> Dieses Cookie wird verwendet, damit Facebook-Pixel auch ordentlich funktioniert.</span></p>
                                <p><strong>Ablaufdatum:</strong><span style="font-weight: 400;"> nach 3 Monaten</span></p>
                                <p><strong>Name:</strong><span style="font-weight: 400;"> comment_author_50ae8267e2bdf1253ec1a5769f48e062311253188-3</span></p>
                                <p><strong>Wert:</strong><span style="font-weight: 400;"> Name des Autors</span></p>
                                <p><strong>Verwendungszweck:</strong><span style="font-weight: 400;"> Dieses Cookie speichert den Text und den Namen eines Users, der beispielsweise einen Kommentar hinterl&auml;sst.</span></p>
                                <p><strong>Ablaufdatum:</strong><span style="font-weight: 400;"> nach 12 Monaten</span></p>
                                <p><strong>Name:</strong><span style="font-weight: 400;"> comment_author_url_50ae8267e2bdf1253ec1a5769f48e062</span></p>
                                <p><strong>Wert:</strong><span style="font-weight: 400;"> https%3A%2F%2Fwww.testseite&hellip;%2F (URL des Autors)</span></p>
                                <p><strong>Verwendungszweck:</strong><span style="font-weight: 400;"> Dieses Cookie speichert die URL der Website, die der User in einem Textfeld auf unserer Webseite eingibt.</span></p>
                                <p><strong>Ablaufdatum:</strong><span style="font-weight: 400;"> nach 12 Monaten</span></p>
                                <p><strong>Name:</strong><span style="font-weight: 400;"> comment_author_email_50ae8267e2bdf1253ec1a5769f48e062</span></p>
                                <p><strong>Wert:</strong><span style="font-weight: 400;"> E-Mail-Adresse des Autors</span></p>
                                <p><strong>Verwendungszweck:</strong><span style="font-weight: 400;"> Dieses Cookie speichert die E-Mail-Adresse des Users, sofern er sie auf der Website bekannt gegeben hat.</span></p>
                                <p><strong>Ablaufdatum:</strong><span style="font-weight: 400;"> nach 12 Monaten</span></p>
                                <p><strong>Anmerkung: </strong><span style="font-weight: 400;">Die oben genannten Cookies beziehen sich auf ein individuelles Userverhalten. Speziell bei der Verwendung von Cookies sind Ver&auml;nderungen bei Facebook nie auszuschlie&szlig;en.</span></p>
                                <p><span style="font-weight: 400;">Sofern Sie bei Facebook angemeldet sind, k&ouml;nnen Sie Ihre Einstellungen f&uuml;r Werbeanzeigen unter</span><a href="https://www.facebook.com/ads/preferences/?entry_product=ad_settings_screen"> <span style="font-weight: 400;">https://www.facebook.com/ads/preferences/?entry_product=ad_settings_screen</span></a><span style="font-weight: 400;"> selbst ver&auml;ndern. Falls Sie kein Facebook-User sind, k&ouml;nnen Sie auf</span><a href="http://www.youronlinechoices.com/de/praferenzmanagement/?tid=311253188"> <span style="font-weight: 400;">http://www.youronlinechoices.com/de/praferenzmanagement/</span></a><span style="font-weight: 400;"> grunds&auml;tzlich Ihre nutzungsbasierte Online-Werbung verwalten. Dort haben Sie die M&ouml;glichkeit, Anbieter zu deaktivieren bzw. zu aktivieren.</span></p>
                                <p><span style="font-weight: 400;">Wenn Sie mehr &uuml;ber den Datenschutz von Facebook erfahren wollen, empfehlen wir Ihnen die eigenen Datenrichtlinien des Unternehmens auf</span><a href="https://www.facebook.com/policy.php"> <span style="font-weight: 400;">https://www.facebook.com/policy.php</span></a><span style="font-weight: 400;">.</span></p>
                                <h2>Google Tag Manager Datenschutzerkl&auml;rung</h2>
                                <p><span style="font-weight: 400;">F&uuml;r unsere Website verwenden wir den Google Tag Manager des Unternehmens Google Inc. F&uuml;r den europ&auml;ischen Raum ist das Unternehmen Google Ireland Limited (Gordon House, Barrow Street Dublin 4, Irland) f&uuml;r alle Google-Dienste verantwortlich. Dieser Tag Manager ist eines von vielen hilfreichen Marketing-Produkten von Google. &Uuml;ber den Google Tag Manager k&ouml;nnen wir Code-Abschnitte von diversen Trackingtools, die wir auf unserer Webseite verwenden, zentral einbauen und verwalten.</span></p>
                                <p><span style="font-weight: 400;">In dieser Datenschutzerkl&auml;rung wollen wir Ihnen genauer erkl&auml;ren was der Google Tag Manager macht, warum wir ihn verwenden und in welcher Form Daten verarbeitet werden.</span></p>
                                <h3>Was ist der Google Tag Manager?</h3>
                                <p><span style="font-weight: 400;">Der Google Tag Manager ist ein Organisationstool, mit dem wir Webseiten-Tags zentral und &uuml;ber eine Benutzeroberfl&auml;che einbinden und verwalten k&ouml;nnen. Als Tags bezeichnet man kleine Code-Abschnitte, die beispielsweise Ihre Aktivit&auml;ten auf unserer Webseite aufzeichnen (tracken). Daf&uuml;r werden JavaScript-Code-Abschnitte in den Quelltext unserer Seite eingesetzt. Die Tags stammen oft von google-internen Produkten wie Google Ads oder Google Analytics, aber auch Tags von anderen Unternehmen k&ouml;nnen &uuml;ber den Manager eingebunden und verwaltet werden. Solche Tags &uuml;bernehmen unterschiedliche Aufgaben. Sie k&ouml;nnen Browserdaten sammeln, Marketingtools mit Daten f&uuml;ttern, Buttons einbinden, Cookies setzen und auch Nutzer &uuml;ber mehrere Webseiten hinweg verfolgen.</span></p>
                                <h3>Warum verwenden wir den Google Tag Manager f&uuml;r unserer Webseite?</h3>
                                <p><span style="font-weight: 400;">Wie sagt man so sch&ouml;n: Organisation ist die halbe Miete! Und das betrifft nat&uuml;rlich auch die Pflege unserer Webseite. Um unsere Webseite f&uuml;r Sie und alle Menschen, die sich f&uuml;r unsere Produkte und Dienstleistungen interessieren, so gut wie m&ouml;glich zu gestalten, brauchen wir diverse Trackingtools wie beispielsweise Google Analytics. Die erhobenen Daten dieser Tools zeigen uns, was Sie am meisten interessiert, wo wir unsere Leistungen verbessern k&ouml;nnen und welchen Menschen wir unsere Angebote noch zeigen sollten. Und damit dieses Tracking funktioniert, m&uuml;ssen wir entsprechende JavaScript-Codes in unsere Webseite einbinden. Grunds&auml;tzlich k&ouml;nnten wir jeden Code-Abschnitt der einzelnen Tracking-Tools separat in unseren Quelltext einbauen. Das erfordert allerdings relativ viel Zeit und man verliert leicht den &Uuml;berblick. Darum n&uuml;tzen wir den Google Tag Manager. Wir k&ouml;nnen die n&ouml;tigen Skripte einfach einbauen und von einem Ort aus verwalten. Zudem bietet der Google Tag Manager eine leicht zu bedienende Benutzeroberfl&auml;che und man ben&ouml;tigt keine Programmierkenntnisse. So schaffen wir es, Ordnung in unserem Tag-Dschungel zu halten.</span></p>
                                <h3>Welche Daten werden vom Google Tag Manager gespeichert?</h3>
                                <p><span style="font-weight: 400;">Der Tag Manager selbst ist eine Domain, die keine Cookies setzt und keine Daten speichert. Er fungiert als blo&szlig;er &bdquo;Verwalter&ldquo; der implementierten Tags. Die Daten erfassen die einzelnen Tags der unterschiedlichen Web-Analysetools. Die Daten werden im Google Tag Manager quasi zu den einzelnen Tracking-Tools durchgeschleust und nicht gespeichert.</span></p>
                                <p><span style="font-weight: 400;">Ganz anders sieht das allerdings mit den eingebundenen Tags der verschiedenen Web-Analysetools, wie zum Beispiel Google Analytics, aus. Je nach Analysetool werden meist mit Hilfe von Cookies verschiedene Daten &uuml;ber Ihr Webverhalten gesammelt, gespeichert und verarbeitet. Daf&uuml;r lesen Sie bitte unsere Datenschutztexte zu den einzelnen Analyse- und Trackingtools, die wir auf unserer Webseite verwenden.</span></p>
                                <p><span style="font-weight: 400;">In den Kontoeinstellungen des Tag Managers haben wir Google erlaubt, dass Google anonymisierte Daten von uns erh&auml;lt. Dabei handelt es sich aber nur um die Verwendung und Nutzung unseres Tag Managers und nicht um Ihre Daten, die &uuml;ber die Code-Abschnitte gespeichert werden. Wir erm&ouml;glichen Google und anderen, ausgew&auml;hlte Daten in anonymisierter Form zu erhalten. Wir stimmen somit der anonymen Weitergabe unseren Website-Daten zu. Welche zusammengefassten und anonymen Daten genau weitergeleitet werden, konnten wir &ndash; trotz langer Recherche &ndash; nicht in Erfahrung bringen. Auf jeden Fall l&ouml;scht Google dabei alle Infos, die unsere Webseite identifizieren k&ouml;nnten. Google fasst die Daten mit Hunderten anderen anonymen Webseiten-Daten zusammen und erstellt, im Rahmen von Benchmarking-Ma&szlig;nahmen, Usertrends. Bei Benchmarking werden eigene Ergebnisse mit jenen der Mitbewerber verglichen. Auf Basis der erhobenen Informationen k&ouml;nnen Prozesse optimiert werden.</span></p>
                                <h3>Wie lange und wo werden die Daten gespeichert?</h3>
                                <p><span style="font-weight: 400;">Wenn Google Daten speichert, dann werden diese Daten auf den eigenen Google-Servern gespeichert. Die Server sind auf der ganzen Welt verteilt. Die meisten befinden sich in Amerika. Unter</span><a href="https://www.google.com/about/datacenters/inside/locations/?hl=de"> <span style="font-weight: 400;">https://www.google.com/about/datacenters/inside/locations/?hl=de</span></a><span style="font-weight: 400;"> k&ouml;nnen Sie genau nachlesen, wo sich die Google-Server befinden.</span></p>
                                <p><span style="font-weight: 400;">Wie lange die einzelnen Tracking-Tools Daten von Ihnen speichern, entnehmen Sie unseren individuellen Datenschutztexten zu den einzelnen Tools.</span></p>
                                <h3>Wie kann ich meine Daten l&ouml;schen bzw. die Datenspeicherung verhindern?</h3>
                                <p><span style="font-weight: 400;">Der Google Tag Manager selbst setzt keine Cookies, sondern verwaltet Tags verschiedener Tracking-Webseiten. In unseren Datenschutztexten zu den einzelnen Tracking-Tools, finden Sie detaillierte Informationen wie Sie Ihre Daten l&ouml;schen bzw. verwalten k&ouml;nnen.</span></p>
<p><span style="font-weight: 400;">Google ist aktiver Teilnehmer beim EU-U.S. Privacy Shield Framework, wodurch der korrekte und sichere Datentransfer pers&ouml;nlicher Daten geregelt wird. Mehr Informationen dazu finden Sie auf</span><a href="https://www.privacyshield.gov/participant?id=a2zt000000001L5AAI"> <span style="font-weight: 400;">https://www.privacyshield.gov/participant?id=a2zt000000001L5AAI&amp;tid=311253188</span></a><span style="font-weight: 400;">. Wenn Sie mehr &uuml;ber den Google Tag Manager erfahren wollen, empfehlen wir Ihnen die FAQs unter</span><a href="https://www.google.com/intl/de/tagmanager/faq.html"> <span style="font-weight: 400;">https://www.google.com/intl/de/tagmanager/faq.html</span></a><span style="font-weight: 400;">.</span></p>',
                'meta_data' => 'Test',
                'language' => 'pl',
                'version' => 'v1',
                'created_at' => now(),
                'updated_at' => now(),
            ],
            [
                'id' => 9,
                'title' => 'AGB',
                'slug' => 'terms-of-use',
                'body' => '<p><strong>Allgemeine Nutzungsbedingungen f&uuml;r die Talkila Social Media Online Plattform&nbsp;</strong></p>'
                    .'<ol>'
                    .'<li><strong>Geltungsbereich der allgemeine Nutzungsbedingungen</strong>'
                    .'<ol>'
                    .'<li>Diese allgemeine Nutzungsbedingungen gelten f&uuml;r die Benutzung der Social Media Online Plattform Talkila durch Anbieter und Nutzer (&bdquo;Anbieter&ldquo; und &bdquo;Nutzer&ldquo; werden nachfolgend weiterhin einzeln &bdquo;Kunde&ldquo; oder gemeinsam &bdquo;Kunden&ldquo; genannt)</li>'
                    .'<li>Die Talkila Social Media Online Plattform wird betrieben von<br />'
                    .'romic WebConsulting<br />'
                    .'Berlinerstra&szlig;e 1b<br />'
                    .'50259 Pulheim<br />'
                    .'<br />'
                    .'Gesch&auml;ftsf&uuml;hrer:<br />'
                    .'Jurica Romic<br />'
                    .'USt-ID: DE278646655<br />'
                    .'Tel: 0152 / 288 70 381<br />'
                    .'E-Mail: <a href="mailto:talkila@blazingsun.space">talkila@blazingsun.space</a></li>'
                    .'</ol>'
                    .'</li>'
                    .'<li><strong>Vertragsschluss und Leistungen</strong>'
                    .'<ol>'
                    .'<li>TALKILA bietet ihren Kunden die Nutzung einer Social Media Online Plattform f&uuml;r bezahlte Internet-Telefonie an. TALKILA erm&ouml;glicht Anbieter und Nutzer, sich zwecks Informationenaustausch &uuml;ber Video- und Audio- Internet-Telefonie (sog. &bdquo;Talks&ldquo;) zu vernetzen.</li>'
                    .'<li>Durch Abschluss des Online-Registrierungsvorgangs und Erstellung eines Profils kommt ein Nutzungsvertrag mit TALKILA zustande. Gegenstand des Nutzungsvertrages ist die kostenlose Nutzung des Profils.</li>'
                    .'<li>F&uuml;r die Erstellung eines Profils ist die Erstellung eines Benutzeraccounts erforderlich. Dieses besteht aus einem Benutzernamen und einem Kennwort (nachfolgend &bdquo;Log-in-Daten&ldquo; genannt). Erstellung eines Benutzeraccounts ist kostenlos.&nbsp;</li>'
                    .'<li>Die Erstellung eines Accounts ist nur unter Angabe einer aktuellen E-Mail-Adresse des Kunden m&ouml;glich. Diese E-Mail-Adresse dient zugleich der Kommunikation mit TALKILA. TALKILA bietet ihren Kunden weiterhin die M&ouml;glichkeit an, sich mit einem g&uuml;ltigen Google Account oder Facebook Account anzumelden. Die Kommunikation mit dem Kunden erfolgt in diesem Falle an der, in dem entsprechenden Account angegebenen E-Mail-Adresse.&nbsp;</li>'
                    .'<li>Der Kunde sichert zu, dass die bei Erstellung seines Accounts verwendeten Daten (nachfolgend &bdquo;Account-Daten&ldquo; genannt) zutreffend und vollst&auml;ndig sind. Die Nutzung von Pseudonymen ist unzul&auml;ssig und f&uuml;hrt zur L&ouml;schung des Accounts durch TALKILA.&nbsp;&nbsp;</li>'
                    .'<li>Jede unbeschr&auml;nkt gesch&auml;ftsf&auml;hige nat&uuml;rliche Person kann sich bei TALKILA anmelden und einen Account erstellen. Juristische Personen k&ouml;nnen ebenfalls einen Firmenaccount erstellen.</li>'
                    .'<li>Bei der Anmeldung eines Kunden als Anbieter auf der Online Plattform, unterliegt seinen Account eine zus&auml;tzliche Verifizierung. Die Verifizierung des Accounts ist f&uuml;r den Kunden kostenlos und erfolgt durch Hochladen seines Personalausweises.&nbsp;&nbsp;&nbsp;</li>'
                    .'<li>TALKILA ist nicht verpflichtet mit jedem Interessenten einen Nutzungsvertrag mit zu schlie&szlig;en. Somit ist TALKILA berechtigt, die Anmeldung eines Kunden zu verweigern. TALKILA beh&auml;lt sich ferner das Recht, den Zugang zu der Social Media Plattform eines Kunden zu sperren sowie gegebenenfalls den Nutzungsvertrag mit sofortiger Wirkung zu k&uuml;ndigen, wenn der Verdacht besteht, dass sein Handeln gegen geltenden Recht oder Rechte Dritter versto&szlig;en hat. Es besteht kein Anspruch des Nutzers auf Aufrechterhaltung einzelner Funktionalit&auml;ten des Portals.</li>'
                    .'<li>Vertragssprache ist ausschlie&szlig;lich Deutsch.</li>'
                    .'<li>TALKILA stellt lediglich Online Plattform Leistungen und Zahlungsabwicklung zwischen Nutzern und Anbietern bereit. Die von den Anbietern auf der Online Plattform angebotenen Leistungen, erbringen die Anbieter gegen&uuml;ber den Nutzern ausschlie&szlig;lich in eigenem Namen und auf eigene Verantwortung.&nbsp;</li>'
                    .'<li>Bei jedweder Kommunikation der Kunden mit anderen Kunden entstandenen etwaigen Vertragsbeziehungen binden ausschlie&szlig;lich die in dieser Kommunikation beteiligten Kunden. TALKILA ist weder Stellvertreter Ihrer Kunden, noch wird TALKILA selbst Vertragspartner. TALKILA ist somit weder an der Erbringung solcher Leistungen verpflichtet, die durch die Kommunikation zwischen ihren Kunden entstanden sind, noch schuldet TALKILA die Erf&uuml;llung jeglicher Leistungen, die mit den oben genannten Leistungen verbunden sein k&ouml;nnen.</li>'
                    .'<li>TALKILA sichert eine mittlere j&auml;hrliche technische Verf&uuml;gbarkeit der Online Plattform von 95 Prozent zu. TALKILA beh&auml;lt sich das Recht, die Online Plattform zum Zwecke technischer &Uuml;berpr&uuml;fung, Wartung und Aktualisierung abzuschalten. Jeder Kunde erteilt TALKILA eine Einwilligung zur Abschaltung der Plattform aus den oben genannten Zwecken mit dem Vertragsschluss. Diese Einwilligung gilt ebenfalls f&uuml;r unangek&uuml;ndigte und kurzfristige Abschaltungen, die f&uuml;r die technische Wartung und Instandhaltung der Online Plattform erforderlich sind. Soweit m&ouml;glich, nimmt TALKILA solche Abschaltungen zu Uhrzeiten vor, wenn der Trafik auf der Plattform m&ouml;glichst niedrig ist.</li>'
                    .'<li>TALKILA haftet nicht f&uuml;r Ausf&auml;lle der Online Plattform aufgrund von h&ouml;herer Gewalt, Energie- oder Rohstoffmangel, Unterbrechung der Energiezufuhr, Arbeitsk&auml;mpfen, beh&ouml;rdlichen oder hoheitlichen Ma&szlig;nahmen.</li>'
                    .'</ol>'
                    .'</li>'
                    .'<li><strong>Mitwirkungspflichten des Kunden&nbsp;</strong>'
                    .'<ol>'
                    .'<li>Der Kunde verpflichtet sich, bei der Erstellung und Verwendung eigener Inhalte geltendes Recht (z.B. Straf-, Wettbewerbs- und Jugendschutzrecht) zu beachten und keine Rechte Dritter (z.B. Namens-, Marken-, Urheber- und Datenschutzrechte) zu verletzen.</li>'
                    .'<li>Der Kunde verpflichtet sich gegen&uuml;ber TALKILA, dass jedwede Inhalte, die in das Portal eingestellt werden, weder durch ihren Inhalt oder die Form gegen geltendes Recht oder die guten Sitten versto&szlig;en. Das Gleiche gilt f&uuml;r das Setzen von externen Links. Nicht erlaubt ist insbesondere das Verbreiten von Inhalten, die'
                    .'<ol>'
                    .'<li>Rassismus</li>'
                    .'<li>Gewaltverherrlichung und Extremismus irgendwelcher Art</li>'
                    .'<li>Aufrufe und Anstiftung zu Straftaten und Gesetzesverst&ouml;&szlig;en, Drohungen gegen Leib, Leben oder Eigentum</li>'
                    .'<li>Hetzen gegen Personen oder Unternehmen</li>'
                    .'<li>pers&ouml;nlichkeitsverletzende &Auml;u&szlig;erungen, Verleumdung, Ehrverletzung und &uuml;ble Nachrede von Nutzern und Dritten sowie Verst&ouml;&szlig;e gegen das Lauterkeitsrecht</li>'
                    .'<li>urheberrechtsverletzende Inhalte oder andere Verletzungen von Immaterialg&uuml;terrechten</li>'
                    .'<li>sexuelle Bel&auml;stigung von Nutzerinnen und Nutzern und Dritten</li>'
                    .'<li>Pornografie</li>'
                    .'<li>anst&ouml;&szlig;ige, sexistische, obsz&ouml;ne, vulg&auml;re, abscheuliche oder ekelerregende Materialien und Ausdrucksweisen<br />'
                    .'darstellen, betreffen oder beinhalten.</li>'
                    .'</ol>'
                    .'</li>'
                    .'<li><strong>Urheberrechtlich gesch&uuml;tzte Inhalte d&uuml;rfen ohne Zustimmung des jeweiligen Rechteinhabers nur im Rahmen des anwendbaren Zitatrechts w&ouml;rtlich in Beitr&auml;ge aufgenommen werden. Die Verbreitung und/oder &ouml;ffentliche Wiedergabe von jedweden Inhalten des Online Portals ohne Einwilligung durch TALKILA ist untersagt.</strong></li>'
                    .'</ol>'
                    .'</li>'
                    .'</ol>'
                    .'<p>&nbsp;</p>'
                    .'<p>&nbsp;</p>'
                    .'<p>&nbsp;</p>',
                'meta_data' => 'TALKILA AGB',
                'language' => 'pl',
                'version' => 'v1',
                'created_at' => now(),
                'updated_at' => now(),
            ],
        ];

        foreach ($pages as $page) {
            Pages::create($page);
        }
    }
}
