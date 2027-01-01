# Figma Make · Næste iteration af WorkTimeFlow

Byg videre på den eksisterende klikbare prototype. Bevar den vandrette topmenu, det fremhævede personfelt og de korte hjælpetekster. Brug dansk. Lad resten af brugerfladen følge WorkTimeFlows nuværende visuelle stil. Giv terminalen sit eget design med valgbare temaer.

## Visuel reference fra WorkTimeFlow

Brug nedenstående Tailwind-klasser fra WorkTimeFlows profil og admin som reference i Figma Make. Omsæt dem til genbrugelige farver og komponenter i prototypen. Bevar prototypens eksisterende temaskift og bind de mørke varianter til det. Lad også de nye kommentartråde og projektvisninger følge disse regler.

| Element | Lyst tema | Mørkt tema |
| --- | --- | --- |
| Side bag arbejdsfladen | `bg-white text-slate-900` | `bg-slate-950 text-slate-100` |
| Arbejdsflade og kort | `bg-white text-zinc-900` | `bg-black text-zinc-300` |
| Sektionstitler og tabelhoved | `bg-zinc-100` | `bg-zinc-950` |
| Kanter omkring paneler og kort | `border-zinc-300` | `border-zinc-800` |
| Hjælpetekst og tidspunkter | `text-zinc-600` | `text-zinc-400` |
| Aktiv menu, bekræftelse og gemt | `text-emerald-700` | `text-emerald-400` |
| Todo-numre, information og detaljer | `text-purple-700` | `text-purple-300` |
| Fejl og sletning | `text-red-700` | `text-red-400` |

- **Typografi.** Brug systemets monospace (`font-mono`) i arbejdsfladen. Brødtekst er 14 px med 20 px linjehøjde, metadata og kompakte knapper 12/16 px, paneloverskrifter 20/28 px i fed. Brug små versaler med øget bogstavafstand til korte sektionsnavne.
- **Form og afstande.** Brug 1 px kanter, lige hjørner på kort, små afrundinger på felter og op til 8 px på dialoger. Brug 8 px indvendigt i kort, 16 px i paneler og 8–12 px mellem elementer. Adskil indhold med tynde linjer og rolige flader.
- **Handlinger.** Markér den aktive topmenu med en smaragdgrøn kant og let tonet baggrund. Brug grøn til gem og bekræft, amber til redigering og advarsler, lilla til detaljer og rød til fejl og sletning. Erstat prototypens gennemgående gule accent med disse farver. Bevar tydelige ikoner og tekster.
- **Kanban.** Fremhæv eget felt med en 4 px venstrekant, en lys tonet flade og “(dig)” ved navnet. Brug projektets diskrete teamfarver emerald, sky, violet, amber, rose og cyan. Bevar neutral baggrund på selve opgavekortene.

Brug disse Tailwind-eksempler i prototypen.

```text
Arbejdsflade   border border-zinc-300 bg-white font-mono text-sm text-zinc-900 dark:border-zinc-800 dark:bg-black dark:text-zinc-300
Aktiv menu     border border-emerald-500 bg-emerald-500/10 text-emerald-700 dark:text-emerald-400
Todo-kort      border border-zinc-300 bg-white p-2 dark:border-zinc-800 dark:bg-black
Primær knap    h-9 bg-emerald-700 px-3 text-xs font-bold text-white hover:bg-emerald-800 disabled:opacity-50
Gemt           rounded border border-emerald-500/20 bg-emerald-500/5 px-2 py-1 text-xs text-emerald-700 dark:text-emerald-400
```

## 1. Afprøv en terminal, der glider ind fra venstre

Bevar den vandrette topmenu øverst. Placér en smal, altid synlig fane med **>_ Terminal** langs arbejdsfladens venstre kant under menuen. Når brugeren aktiverer fanen, glider terminalen ind fra venstre, og markøren står klar i kommandofeltet. Lad samme fane lukke terminalen igen. Giv også mulighed for at lukke med Esc og en tydelig lukkeknap.

På en bred skærm skal man kunne arbejde i terminalen og se Kanban ved siden af. Vis også, hvordan det fungerer med Todo-detaljer åbne til højre. På mobil kan terminalen dække arbejdsfladen. Bevar historik og ufærdig indtastning, når brugeren skjuler terminalen eller skifter visning. Brug monospace, simuleret output og mulighed for fuld skærm. Alle handlinger skal fortsat kunne udføres i den grafiske brugerflade.

### Giv terminalen et nyt udtryk i Figma

Design terminalens værktøjslinje, kommandofelt, markør, historik og tabeller på ny. Lad terminalen have sit eget tema, så brugeren fx kan have en mørk terminal på en lys arbejdsflade. Afprøv disse tre forslag med samme indhold og opbygning.

| Terminaltema | Baggrund | Tekst | Prompt og markør | Information | Fejl |
| --- | --- | --- | --- | --- | --- |
| Papir | `#FAFAFA` | `#18181B` | `#047857` | `#7E22CE` | `#B91C1C` |
| Midnat | `#0F172A` | `#E2E8F0` | `#5EEAD4` | `#C4B5FD` | `#FCA5A5` |
| Rav | `#1C1917` | `#FEF3C7` | `#FBBF24` | `#93C5FD` | `#FDA4AF` |

Vis den samme korte session i hvert tema med en prompt, en liste over to Todos, en bekræftelse og en fejl med forklaring. Vis tydeligt, hvilken celle der har fokus, og hvilken der redigeres. Brug både tekst og farve til status. Vis temaet i både sidepanelet og fuld skærm.

### Min profil · Terminal

Tilføj en afkrydsningsboks med teksten **“Åbn terminalen ved start”** og hjælpeteksten “Du kan altid åbne og lukke terminalen i venstre side.”

Placér **Terminaltema** lige under afkrydsningsboksen. Vis små klikbare eksempler med den samme prompt i hvert tema. Ved valg opdateres eksemplet og en eventuelt åben terminal straks. Bevar valget lokalt i prototypen. Resten af arbejdsfladens farver skal forblive uændrede.

Afprøv begge starttilstande. Med flueben åbner terminalen automatisk, når brugeren åbner arbejdsfladen. Uden flueben vises kun fanen. Gem valget lokalt i prototypen. At åbne eller lukke terminalen manuelt gælder kun for den aktuelle visning af arbejdsfladen. Menuskift skal bevare terminalens tilstand.

**Gør det klikbart.** Freja sætter fluebenet og genindlæser siden. Terminalen åbner. Hun lukker den og går til Kanban, hvor den forbliver lukket. Ved næste genindlæsning åbner den igen. Freja fjerner fluebenet og genindlæser. Nu vises kun fanen.

## 2. Åbn en Todo og tal om opgaven

Gør alle Todo-kort klikbare, også afsluttede kort og kort hos en kollega. Lad opgavens titel i ugeskemaet åbne samme visning. Et klik åbner et detaljepanel til højre under menuen. Træk og slip samt knapper som “Tag opgave” og “Registrér tid” skal fortsat fungere selvstændigt.

- Vis nummer, titel, kort beskrivelse, klikbart projektnavn, status, ansvarlig og min registrerede tid. Vis kun handlinger, der passer til opgavens status og brugerens adgang.
- Giv kommentarer god plads, inspireret af Jira. Vis forfatter, initialer, tidspunkt og tekst. Gør det muligt at skrive en kommentar og svare direkte på en andens kommentar. Vis svar samlet under den oprindelige kommentar.
- Vis “Skriv en kommentar til #184” ved skrivefeltet og en tydelig **Send**-knap. Opdatér antallet ved taleboblen på kortet, når kommentaren er sendt. Bevar samtalen, når kortet flyttes.
- Vis, at en kollega kan bidrage til diskussionen uden at overtage eller flytte opgaven.

### Vis seneste aktivitet og hvem der har arbejdet på opgaven

Gør det muligt at skimme tavlen og se, hvilke opgaver der lige er sket noget på. Vis en diskret linje på hvert kort med **Opdateret for 12 min. siden** og en lille række profilbilleder. I detaljepanelet skal der stå præcist, hvem der sidst ændrede hvad og hvornår, fx “Freja svarede på en kommentar · 15. september 2026 kl. 14.32”.

- Afprøv, at kommentarer, rettelser, flytninger og ændringer i tidsregistrering opdaterer tidspunktet. Ved efterregistrering bruges tidspunktet for ændringen, selv om arbejdet blev udført tidligere. At åbne kortet ændrer intet.
- Vis under **Har arbejdet på opgaven** alle, der har registreret tid på den, også efter overdragelse. Vis hver person én gang. Hold den aktuelle ansvarlige tydeligt adskilt. En kommentar alene giver ikke et profilbillede i denne gruppe.
- Vis op til tre små profilbilleder på kortet og fx **+2** for resten. Brug initialer, hvis et billede mangler. Vis fuldt navn ved hover, tastaturfokus eller tryk på mobil. Åbn hele navnelisten med **+2**. Vis ingen individuelle timetal for kolleger.
- Vis også et nyt kort uden registreret arbejde. Brug oprettelsestidspunktet, indtil der er en ændring.

## 3. Åbn projektet og tal med teamet

Gør projektnavnet klikbart på tavlen, i Todo-detaljerne og på dashboardets projektliste. Hold pilen til projektskift adskilt fra linket til projektet. Åbn en projektvisning med kunde, projektnavn, teams, en genvej til tavlen og et fælles samtaleområde for projektets medlemmer.

Afprøv to varianter med de samme beskeder, så de kan sammenlignes i prototypen. Brug et midlertidigt valg i prototypeindstillingerne til at skifte variant.

- **A · Forum** — Vis emner med overskrift, seneste aktivitet og antal svar. Lad brugeren oprette et emne, åbne en tråd og svare.
- **B · Chat** — Vis beskeder kronologisk med et skrivefelt nederst. Lad brugeren svare på en konkret besked med et kort citat.

Gør det tydeligt, om man skriver til hele projektet eller kommenterer en bestemt Todo. En besked i projektet kan linke til **#184 Ret søgning på mobil** uden at kopiere opgavens kommentarer ind i projektets samtale.

## Gør dette forløb klikbart

1. Freja åbner **#184 Ret søgning på mobil** på Kanban. Jonas har skrevet “Søgningen lukker, når jeg trykker Enter på iPhone.” Freja svarer “Jeg kan genskabe det. Jeg tester rettelsen i Safari.”
2. Freja klikker på **Kundeportal** i opgavens detaljer. Hun spørger hele projektet “Hvilke mobilbrowsere skal vi teste inden fredag?” og linker til #184.
3. Jonas svarer “Safari og Chrome. Jeg tager Chrome.” Vis, hvordan Freja finder svaret igen i begge varianter.
4. Freja åbner #184 fra beskeden og vender tilbage til samme sted på tavlen. Hendes svar findes stadig på opgaven, og projektets samtale ligger for sig.
5. Freja registrerer tid og sender kortet til Review. Jonas tager det og registrerer tid på gennemgangen. Vis begge profilbilleder på #184, Jonas som ansvarlig og den seneste opdatering. Freja kan se Jonas’ navn ved at holde musen over billedet.

Brug lokale demodata. Vis også en tom samtale, en afsendelsesfejl med bevaret tekst og en smal mobilvisning. Lad Esc lukke detaljepanelet og føre fokus tilbage til kortet.

**Hold tidsregistreringen enkel.** Bevar én linje med datovalg og ugeknapper samt én kompakt tabel med en række pr. Todo, mandag til søndag og totaler. Lad brugeren skrive tid direkte i en celle på egne aktive opgaver. Fjern den ekstra dagsvælger, demodatoknappen og den separate formular under hver række.
