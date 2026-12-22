# Polices embarquées

Ces fichiers ne servent **qu'au PDF** : Dompdf n'embarque ni Cormorant Garamond ni Jost, et ne
sait pas aller les chercher. Sur le site, les deux familles sont chargées depuis Google Fonts
par `templates/base.html.twig` ; ces copies-ci ne sont pas servies au navigateur.

| Fichier | Famille | Graisse | Usage dans le PDF |
|---|---|---|---|
| `CormorantGaramond-SemiBold.ttf` | Cormorant Garamond | 600 | « Vélin », le montant |
| `CormorantGaramond-MediumItalic.ttf` | Cormorant Garamond | 500 italique | le message de la carte |
| `Jost-Regular.ttf` | Jost | 400 | la signature et le code |

Les deux familles sont sous **licence SIL Open Font 1.1**, qui autorise la redistribution avec
le logiciel : `OFL-CormorantGaramond.txt` et `OFL-Jost.txt`, copiés depuis les dépôts des
auteurs. Les fichiers viennent de l'API Google Fonts, au format TrueType :

```bash
curl -A "Mozilla/4.0 (compatible)" \
  "https://fonts.googleapis.com/css2?family=Cormorant+Garamond:ital,wght@0,600;1,500&family=Jost:wght@400"
```

La réponse donne les URL `.ttf` à télécharger. Un navigateur récent recevrait du woff2, que
Dompdf ne lit pas : d'où l'agent utilisateur ancien.
