# Designbrief til Figma · WorkTimeFlow

Lav et designforslag og en klikbar prototype til medarbejderens profilside i WorkTimeFlow. Siden er den daglige arbejdsplads for en medarbejder, som deler projekter med flere teams og selv registrerer sin tid. Designet skal kunne bruges som skabelon for den færdige webapp.

**Den vigtigste opgave er at gøre vejen fra et fælles opgavekort til en personlig tidsregistrering enkel.** Medarbejderen skal altid kunne se, hvilket projekt der er valgt, hvilke opgaver vedkommende selv har taget, og hvilken dato der registreres tid på.

## Vis dette forløb i prototypen

1. Freja åbner Kanban og vælger **Nordlys / Kundeportal / Webteam**.
2. Hun tager **#184 Ret søgning på mobil** fra Pending ved at trække kortet til sit eget felt, **Freja (dig)**. Hun har allerede to andre opgaver. Der starter intet ur.
3. Hun vælger **Registrér tid** på kortet. Tidsregistrering åbner med den rigtige række i fokus.
4. Hun vælger en dato tre måneder tilbage, tirsdag 15. september 2026. Vis uge 38 med datoerne 14.–20. september. Hun indtaster **1:35**. Tirsdag havde i forvejen 2:10 på en anden opgave. Dagens total bliver **3:45**. Vis også opdateret række- og ugetotal samt en diskret bekræftelse.
5. Freja går tilbage til samme projekt og flytter kortet til Review. En kollega kan nu tage det. Når Freja åbner uge 38 igen, står hendes 1:35 stadig på opgaven i en skrivebeskyttet række. Kollegens timer indgår aldrig i hendes total.

## Fire visninger i én arbejdsflade

Bevar den vandrette topmenu fra første designforslag. Placér terminalen øverst over arbejdsfladen som i WorkTimeFlows adminvisning. Lige under terminalen samles **Dashboard · Kanban board · Tidsregistrering · Min profil** i én vandret menu med tydelig markering af den aktive visning. Lad indholdet bruge hele bredden under menuen. Brug samme kanter og afstande på tværs af visningerne, så toppen og indholdet hænger visuelt sammen.

Bevar virksomhedens logo og navn, aktiv bruger, temaskift og log ud. Skift mellem visninger uden fuld genindlæsning. Alle handlinger skal kunne udføres uden at skrive kommandoer.

Bevar den korte vejledning fra første forslag. Vis næste mulige handling dér, hvor brugeren har brug for den. Før projektvalg kan der stå “Vælg et projekt for at se teamets opgaver”. I et tomt personfelt kan der stå “Træk en opgave hertil, eller vælg Tag opgaven på kortet”. Lad hjælpen vige for indholdet, når feltet er i brug.

### Dashboard

Giv et hurtigt overblik over antal tilgængelige projekter, antal Todos og egne registrerede timer i indeværende uge. Gør det oplagt at gå direkte til Kanban eller Tidsregistrering. Dashboardet skal fortsat vise denne uge, når brugeren har besøgt en historisk uge.

### Kanban board

- Saml kunde, projekt og brugerens teams i ét projektvalg. Vis kun projekter, brugeren har adgang til via sine teams.
- Giv **Ny Todo** en tydelig placering ved projektvalget. En lille dialog viser projektet og kræver kun et navn. Kortet oprettes i Backlog.
- Vis de fælles felter **Backlog, Pending, Review og Done** samt et personligt felt pr. teammedlem. Gør eget felt nemt at finde. Vis både en kompakt tavle med initialer og en udvidet visning. Afprøv layoutet med 22 personer og 50 kort, lange titler og flere teams. Undgå at gentage samme kort på tværs af teams.
- Et kort viser opgavenummer, titel, ansvarlig, egen registreret tid og relevante handlinger. Gør det tydeligt, om kortet er ledigt, hos mig eller låst hos en kollega. Giv et tastaturbetjent alternativ til træk og slip.
- Man kan tage flere kort selv. Man kan hverken tildele andre opgaver direkte eller flytte en kollegas aktive kort. Vis, hvad der sker, hvis to personer forsøger at tage samme kort samtidig.

Den normale arbejdsgang er **Backlog → eget felt → Pending → eget felt → Review → eget felt → Done**. Et ophold i eget felt viser, hvem der forbereder, udfører eller gennemgår opgaven. En anden person kan tage næste trin. Backlog må ikke indeholde registreret tid.

### Tidsregistrering

Forenkl denne visning i forhold til første forslag. Brug WorkTimeFlows eksisterende ugeskema som skabelon. Øverst er der én kompakt linje med datovalg og ugeknapper. Lige under den står uge og år samt én tabel. Brug tabellens egne totaler og undgå ekstra oversigtskort, diagrammer og separate indtastningspaneler.

| Projekt og Todo | Man 14/9 | Tir 15/9 | Ons 16/9 | Tor 17/9 | Fre 18/9 | Lør 19/9 | Søn 20/9 | I alt |
|---|---:|---:|---:|---:|---:|---:|---:|---:|
| Kundeportal · #184 Ret søgning på mobil | – | **1:35** | – | – | – | – | – | 1:35 |
| Kundeportal · #162 Test login | – | 2:10 | – | – | – | – | – | 2:10 |
| **I alt** | 0:00 | **3:45** | 0:00 | 0:00 | 0:00 | 0:00 | 0:00 | **3:45** |

- Vis én uge fra mandag til søndag med ugenummer, ugeår, datoer, datovælger og knapperne **Forrige uge**, **I dag** og **Næste uge**. Fremhæv den valgte dato, og bevar valget ved genindlæsning.
- Vis én række pr. egen aktiv Todo på tværs af projekter, også ved nul minutter. Medtag projektnavn, opgavenummer, titel og total. Vis totaler pr. dag og for hele ugen.
- Lad brugeren indtaste timer og minutter direkte i egne aktive rækker. Opgavens start- og slutdato må ikke begrænse datovalget. Flere registreringer samme dag skal tælle med uden tab af eksisterende tid.
- Skeln tydeligt mellem redigerbare felter og egen historik efter overdragelse. Vis tilstandene gemmer, gemt og fejl. Ved fejl skal brugeren kunne rette sin indtastning uden at miste den.

### Min profil

Vis brugernavn og e-mail i en enkel, læsbar oversigt.

## Visuel retning og leverance

Start med desktop. Vis også, hvordan man tager en opgave og registrerer tid på en smal mobilskærm. Brug et kompakt, roligt layout med tydeligt hierarki og let aflæselige tal. Brug grøn til bekræftelse, amber til redigering og advarsler, lilla til information og rød til fejl og sletning. Supplér farver med tekst eller ikoner. Vis tydeligt tastaturfokus.

Lav de fire visninger med genbrugelige komponenter og Auto Layout. Vis Kanban og tidsregistrering i både lyst og mørkt tema. Brug dansk i prototypen og giv plads til engelske tekster. Medtag tomme visninger, fx ingen projekter og en uge uden timer eller aktive opgaver.

## Hvad er åbent for forslag?

Ugevisning og datovalg findes allerede. Direkte tidsindtastning i profilens ugeskema og genvejen fra kort til den relevante række er mål for designet. Profilterminalen har endnu ingen tilkoblede kommandoer.

Vis gerne to små varianter af, hvordan man efterregistrerer på en afsluttet opgave og får den ud af sit felt igen. Sammenlign en **Læg tilbage**-knap med manuel flytning til den oprindelige fase. Historikken skal bevares, og nye opgaver må ikke kunne springe Review over. Valget er endnu åbent.
