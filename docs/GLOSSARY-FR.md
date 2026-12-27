# French glossary

**Status: approved by the maintainer, 2026-12-22.** The theme's French
(`language/fr.po`) uses these terms, and the modules' catalogues follow them.
Changing one here means changing it in every catalogue that has it.

The theme and the DRE modules share one text domain, so a string they have in
common has one translation. The theme's `language/fr.po` is the reference;
`npm run check:contract` compares each module's `fr.po` with it.

## Rules

- Address the reader as *vous*. Buttons and links use the infinitive
  (*Copier*, *Parcourir*); instructions use the imperative (*Exportez votre
  liste*).
- Capital on the first word only: *Texte intégral*, not *Texte Intégral*.
- Name both genders for people (*chercheurs et chercheuses*), or use a neutral
  term (*responsable scientifique*, *personnes*). No *point médian*, which
  screen readers and search handle badly.
- No-break space before a colon and inside « », narrow no-break space before
  `; ! ? %`, and the curly apostrophe. `npm run i18n:check` enforces these.
- Do not build a sentence around an inserted name that would need *de*, *du*
  or *des*: put it after a colon (*L'équipe de recherche de : %s*).
- A string Omeka core has keeps core's French, except those listed below.

## Terms

| English | French | Note |
| --- | --- | --- |
| record | notice | any page describing something |
| material | document(s) | what a notice describes; *documents eux-mêmes* against the description |
| research item | document de recherche | covers photographs, recordings, objects and datasets |
| item, item set, media | contenu, collection, média | core's terms |
| project | projet | |
| Research section | section de recherche | the Cluster's own usage |
| Cluster Chronicles | Chroniques du Cluster | translated, not kept as a title |
| featured collections | collections à la une | |
| Cluster of Excellence | Cluster d'excellence | never *pôle*; *le Cluster* for short |
| University of Bayreuth | Université de Bayreuth | |
| Digital Research Environment (DRE) | Environnement de recherche numérique (DRE) | the acronym stays, masculine: *le DRE* |
| AMRC | AMRC | the acronym stays, no plural *s* |
| principal investigator | responsable scientifique | |
| knowledge graph | graphe de connaissances | |
| linked data, linked open data | données liées, données ouvertes liées | |
| linked resources, connections | ressources liées | |
| (research) shortlist | sélection (de recherche) | |
| full text | texte intégral | |
| dump | export complet | |
| subject, tag, topic | sujet, mot-clé, thème | |
| location, place | lieu | |
| dashboard, visualisation | tableau de bord, visualisation | |

AMIRA, DRE Search, RDSpace, Collections@UBT, Wikidata, ICDL, ILAM and BayGlo
are names and stay as they are.

## Where the theme departs from core

Omeka loads the active theme's catalogue in `MvcListeners::prepareSite()`,
which runs on both the public site and its Site Admin pages
(`/admin/site/s/<slug>/*`, including Theme Settings). The overrides below
therefore also appear in Site Admin for sites using this theme when the admin
locale is French; outside site-scoped admin pages, Omeka core's own
translations apply.

| English | Core | Here | Why |
| --- | --- | --- | --- |
| Search | Recherche | Rechercher | a button |
| Editor | Éditeur | Responsable d’édition | the person; *Éditeur* is the publishing house |
| Publisher | Editeur | Éditeur | spelling |
| Go | Traiter | Aller | goes to a page number |
| of %s | de %s | sur %s | *Page 3 sur 12* |
| No pages found | Aucune page correspondante | Aucune page trouvée | also shown without a search |
| Something went wrong | Quelque chose s'est mal passé | Une erreur s'est produite | register |
| Search results for “%s” | … "%s" | … « %s » | French quotation marks |

## Strings the modules share without the theme

For the modules' own catalogues, which must agree with each other.

| English | French | In |
| --- | --- | --- |
| Affiliation | Affiliation | Visualizations, Search |
| Close popup | Fermer la fenêtre | Visualizations, Search |
| Current location | Localisation actuelle | Visualizations, Search |
| Date | Date | Visualizations, Search |
| Author / Editor | Auteur / Responsable d’édition | Search |
| Download data (CSV) | Télécharger les données (CSV) | Visualizations, Linked Data |
| Exit fullscreen | Quitter le plein écran | Visualizations, Search |
| Filters | Filtres | Visualizations, Search |
| Fullscreen | Plein écran | Visualizations, Search |
| Genres | Genres | Visualizations, Search |
| Heading | Titre | Visualizations, Linked Data |
| Institution | Institution | Visualizations, Search |
| Links | Liens | Visualizations, Linked Data |
| Loading… | Chargement… | Visualizations, Search, Linked Data |
| Map | Carte | Visualizations, Search |
| Member | Membre | Visualizations, Search |
| Next page | Page suivante | Visualizations, Search |
| No records match that search. | Aucune notice ne correspond à cette recherche. | Visualizations, Search |
| Place | Lieu | Visualizations, Search |
| Place of origin | Lieu d'origine | Visualizations, Search |
| Places | Lieux | Visualizations, Linked Data |
| Previous page | Page précédente | Visualizations, Search |
| Project | Projet | Visualizations, Search |
| Publisher | Éditeur | Search, Linked Data |
| Publisher name | Nom de l'éditeur | SEO, Linked Data |
| Research projects | Projets de recherche | Visualizations, Search |
| Research sections | Sections de recherche | Visualizations, Search, Linked Data |
| Series | Série | Visualizations, Search |
| Status | Statut | Search, SEO |
| Subject | Sujet | Visualizations, Search |
| The map could not be loaded. | La carte n'a pas pu être chargée. | Visualizations, Search |
| Title | Titre | Visualizations, Search |
| Toggle attribution | Afficher ou masquer l'attribution | Visualizations, Search |
| Type | Type | Visualizations, Search |
| Untitled | Sans titre | Visualizations, Search |
| Use Ctrl + scroll to zoom the map | Utilisez Ctrl + défilement pour zoomer sur la carte | Visualizations, Search |
| Use two fingers to move the map | Utilisez deux doigts pour déplacer la carte | Visualizations, Search |
| Use ⌘ + scroll to zoom the map | Utilisez ⌘ + défilement pour zoomer sur la carte | Visualizations, Search |
| Yes | Oui | Visualizations, Search |
| Zoom in | Zoom avant | Visualizations, Search |
| Zoom out | Zoom arrière | Visualizations, Search |
