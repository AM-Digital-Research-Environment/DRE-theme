<?php
/**
 * The field names AMIRA's resource templates give their properties, listed so
 * that they can be translated.
 *
 * They are data: an administrator types them into a template ("Alternate
 * label"), so no source file holds them and `npm run i18n:extract` would never
 * see them. view/common/resource-values.phtml, the annotation popovers and
 * the Linked resources filters pass each one through translate(); this list
 * only puts them in language/template.pot. Nothing loads it at run time.
 *
 * A label renamed or added in a template shows in English until it is added
 * here and in language/fr.po. Labels core or the theme's own copy already
 * translates (Title, Author, Language, Journal, …) are left out, unless the
 * theme's French differs from core's (docs/GLOSSARY-FR.md).
 */
return [
    // Publications, theses and books
    'Author(s)', // @translate
    'Authors', // @translate
    'Editor', // @translate
    'Editors', // @translate
    'Publisher', // @translate
    'Publication type', // @translate
    'Conference / Proceedings', // @translate
    'Presented at', // @translate
    'Place of publication', // @translate
    'Number in series', // @translate
    'Number of pages', // @translate
    'Page count', // @translate
    'Page start', // @translate
    'Page end', // @translate
    'Published at', // @translate
    'Translated title', // @translate
    'Keywords', // @translate
    'Defense date', // @translate
    'University', // @translate
    'Host institution', // @translate
    'Site / blog', // @translate
    'ISBN', // @translate
    'ISSN', // @translate
    'URN', // @translate
    'Identifier (ERef/EPub, Wikidata)', // @translate
    'Wikidata', // @translate
    // Dates
    'Year', // @translate
    'Captured Date', // @translate
    'Copyright Date', // @translate
    'Created Date', // @translate
    'Display Date', // @translate
    'Issued Date', // @translate
    'Modified Date', // @translate
    'Valid Date', // @translate
    // Places, holdings and relations
    'Place', // @translate
    'Place of Origin', // @translate
    'Country of origin', // @translate
    'Current Location', // @translate
    'Repository', // @translate
    'Parent project', // @translate
    'Funded by', // @translate
    'Constituent', // @translate
    'Depicts', // @translate
    'Host item', // @translate
    'Other format of', // @translate
    'Other version of', // @translate
    'Preceding item', // @translate
    'Succeeding item', // @translate
    'Related', // @translate
    'Target audience', // @translate
    'Podcast series', // @translate
    'Episode number', // @translate
    'YouTube playlist', // @translate
    'Transcript', // @translate
    // People and roles
    'Actor', // @translate
    'Addressee', // @translate
    'Arranger', // @translate
    'Artist', // @translate
    'Artistic director', // @translate
    'Associated name', // @translate
    'Cinematographer', // @translate
    'Collector', // @translate
    'Compiler', // @translate
    'Composer', // @translate
    'Copyright holder', // @translate
    'Curator', // @translate
    'Data contributor', // @translate
    'Director', // @translate
    'Film director', // @translate
    'Filmmaker', // @translate
    'Former owner', // @translate
    'Guest(s)', // @translate
    'Host', // @translate
    'Interviewee', // @translate
    'Interviewer', // @translate
    'Member(s)', // @translate
    'Moderator', // @translate
    'Musician', // @translate
    'Narrator', // @translate
    'Organizer', // @translate
    'Other', // @translate
    'Panelist', // @translate
    'Patron', // @translate
    'Photographer', // @translate
    'Principal Investigator(s)', // @translate
    'Producer', // @translate
    'Production company', // @translate
    'Provider', // @translate
    'Publishing director', // @translate
    'Recordist', // @translate
    'Reporter', // @translate
    'Research team head', // @translate
    'Research team member', // @translate
    'Screenwriter', // @translate
    'Secretary', // @translate
    'Signer', // @translate
    'Singer', // @translate
    'Sound engineer', // @translate
    'Speaker', // @translate
    'Spokesperson', // @translate
    'Sponsor', // @translate
    'Television director', // @translate
    'Transcriber', // @translate
    'Translator', // @translate
    'Videographer', // @translate
    'Vocalist', // @translate
    // Vocabulary labels Omeka core has no French for
    'degree granting institution', // @translate
    'has subtitle', // @translate
    'has translated title', // @translate
    'has URL', // @translate
    'is funded by', // @translate
    'latitude', // @translate
    'longitude', // @translate
    'publication place', // @translate
    'speaker', // @translate
    'thesis advisor', // @translate
    'RDSpace Handle', // @translate
];
