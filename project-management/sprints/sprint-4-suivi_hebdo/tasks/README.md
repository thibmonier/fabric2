# Tâches — Sprint 4 (suivi hebdomadaire)

> Statuts suivis dans `.bmad/sprint-status.yaml` (`to-do | in-progress | done | blocked`), jamais ici.

## Synthèse

| US | Titre | Points | Tâches | Heures |
|----|-------|--------|--------|--------|
| US-038 | Corriger les écarts de la démonstration du sprint 3 | 3 | 8 | 10,5h |
| US-009 | Échéancier et alerte de facturation | 5 | 8 | 13,5h |
| US-010 | Staffing prévu à 8 semaines par personne et par profil | 5 | 7 | 12,5h |
| US-011 | Point hebdomadaire prérempli par les données importées | 5 | 7 | 16,5h |
| US-012 | Cotations par axe et statut global justifié | 5 | 7 | 10h |
| US-013 | Confiance dans le prochain jalon et dérive de date | 3 | 5 | 7,5h |
| US-014 | Fil de notes CP / DP avec décisions et actions | 5 | 7 | 14h |
| US-015 | Demander un arbitrage et y répondre | 5 | 8 | 15,5h |
| US-022 | Graphiques ECharts lisibles avec tableau de données | 5 | 7 | 11h |
| - | Tâches transverses | - | 4 | 7h |
| **Total** | | **41** | **68** | **118h** |

## US-038 : Corriger les écarts de la démonstration du sprint 3 (Epic EPIC-005, 3 points)

| ID | Type | Tâche | Estimation | Dépend de |
|----|------|-------|------------|-----------|
| TASK-129 | [DOC] | Relire les 5 écarts et leurs maquettes | 0,5h | TASK-126 |
| TASK-130 | [FE-WEB] | Imports : bouton « Parcourir » et colonne « Fichier » | 1,5h | TASK-129 |
| TASK-131 | [FE-WEB] | Correspondances : liste des identifiants inconnus avec « Rattacher » | 2,5h | TASK-129 |
| TASK-132 | [BE] | Date du dernier import pour l'en-tête | 1h | TASK-129 |
| TASK-133 | [FE-WEB] | En-tête, liste des projets et noms d'affichage | 1,5h | TASK-132 |
| TASK-134 | [FE-WEB] | Accueil administrateur : « Identifiants à rattacher » | 1h | TASK-131 |
| TASK-135 | [TEST] | Behat des cinq écarts | 1,5h | TASK-130, TASK-131, TASK-133, TASK-134 |
| TASK-136 | [REV] | Revue DoD et comparaison navigateur US-038 | 1h | TASK-135 |

**Total estimé** : 10,5h

## US-009 : Échéancier et alerte de facturation (Epic EPIC-002, 5 points)

| ID | Type | Tâche | Estimation | Dépend de |
|----|------|-------|------------|-----------|
| TASK-137 | [DOC] | Écarts admis de l'échéancier | 0,5h | TASK-126 |
| TASK-138 | [DB] | Tables echeance, alerte et seuil | 1,5h | - |
| TASK-139 | [BE] | Règle EcheanceNonFacturee avec horloge injectée | 2,5h | TASK-138 |
| TASK-140 | [BE] | Import des échéances et anomalie incohérente | 2h | TASK-138 |
| TASK-141 | [BE] | API des échéances | 1,5h | TASK-139 |
| TASK-142 | [FE-WEB] | Bloc Échéancier sur la fiche projet | 2,5h | TASK-137, TASK-139 |
| TASK-143 | [TEST] | Behat échéancier et parité écran/API | 2h | TASK-140, TASK-141, TASK-142 |
| TASK-144 | [REV] | Revue DoD et fidélité US-009 | 1h | TASK-143 |

**Total estimé** : 13,5h

## US-010 : Staffing prévu à 8 semaines par personne et par profil (Epic EPIC-002, 5 points)

| ID | Type | Tâche | Estimation | Dépend de |
|----|------|-------|------------|-----------|
| TASK-145 | [DOC] | Écarts admis du staffing à 8 semaines | 0,5h | TASK-126 |
| TASK-146 | [DB] | Tables affectation et absence | 1,5h | - |
| TASK-147 | [BE] | Import CSV des affectations | 2,5h | TASK-146 |
| TASK-148 | [BE] | Requête Staffing8Semaines et API | 2,5h | TASK-146 |
| TASK-149 | [FE-WEB] | Bloc Staffing à 8 semaines sur la fiche projet | 2,5h | TASK-145, TASK-148 |
| TASK-150 | [TEST] | Behat staffing et parité écran/API | 2h | TASK-147, TASK-149 |
| TASK-151 | [REV] | Revue DoD et fidélité US-010 | 1h | TASK-150 |

**Total estimé** : 12,5h

## US-011 : Point hebdomadaire prérempli par les données importées (Epic EPIC-003, 5 points)

| ID | Type | Tâche | Estimation | Dépend de |
|----|------|-------|------------|-----------|
| TASK-152 | [DOC] | Maquette sombre du point hebdomadaire et écarts admis | 2,5h | TASK-126 |
| TASK-153 | [DB] | Table point_hebdo | 1,5h | - |
| TASK-154 | [BE] | Préremplissage du point | 2,5h | TASK-153 |
| TASK-155 | [BE] | Création du point, refus du doublon et API | 2,5h | TASK-153, TASK-154 |
| TASK-156 | [FE-WEB] | Live Component PointHebdo (reste à faire, santé, note, synthèse) | 4h | TASK-152, TASK-155 |
| TASK-157 | [TEST] | Behat point hebdomadaire, parité écran/API et mesure du temps | 2,5h | TASK-156 |
| TASK-158 | [REV] | Revue DoD et fidélité US-011 | 1h | TASK-157 |

**Total estimé** : 16,5h

## US-012 : Cotations par axe et statut global justifié (Epic EPIC-003, 5 points)

| ID | Type | Tâche | Estimation | Dépend de |
|----|------|-------|------------|-----------|
| TASK-159 | [DOC] | Écarts admis des cotations | 0,5h | TASK-152 |
| TASK-160 | [DB] | Table cotation | 1h | TASK-153 |
| TASK-161 | [BE] | Règle de statut global justifié et rouge imposé | 2,5h | TASK-160, TASK-155 |
| TASK-162 | [BE] | Cotations dans l'API du point | 1h | TASK-161 |
| TASK-163 | [FE-WEB] | Section Santé du projet du point | 2,5h | TASK-159, TASK-156, TASK-161 |
| TASK-164 | [TEST] | Behat cotations et parité écran/API | 2h | TASK-162, TASK-163 |
| TASK-165 | [REV] | Revue DoD et fidélité US-012 | 0,5h | TASK-164 |

**Total estimé** : 10h

## US-013 : Confiance dans le prochain jalon et dérive de date (Epic EPIC-003, 3 points)

| ID | Type | Tâche | Estimation | Dépend de |
|----|------|-------|------------|-----------|
| TASK-166 | [DB] | Table jalon et confiance du point | 1h | TASK-153 |
| TASK-167 | [BE] | Dérive de date et confiance reprise | 2,5h | TASK-166, TASK-154 |
| TASK-168 | [FE-WEB] | Section Jalon du point | 2h | TASK-152, TASK-156, TASK-167 |
| TASK-169 | [TEST] | Behat jalon et parité écran/API | 1,5h | TASK-168 |
| TASK-170 | [REV] | Revue DoD et fidélité US-013 | 0,5h | TASK-169 |

**Total estimé** : 7,5h

## US-014 : Fil de notes CP / DP avec décisions et actions (Epic EPIC-003, 5 points)

| ID | Type | Tâche | Estimation | Dépend de |
|----|------|-------|------------|-----------|
| TASK-171 | [DOC] | Maquette du fil de notes (filtres, recherche, saisie) et écarts admis | 2,5h | TASK-126 |
| TASK-172 | [DB] | Table note et index plein texte | 1,5h | - |
| TASK-173 | [BE] | Ajout de note, recherche et filtre | 2,5h | TASK-172 |
| TASK-174 | [BE] | API des notes | 1,5h | TASK-173 |
| TASK-175 | [FE-WEB] | Live Component FilNotes | 3h | TASK-171, TASK-174 |
| TASK-176 | [TEST] | Behat fil de notes et parité écran/API | 2h | TASK-175 |
| TASK-177 | [REV] | Revue DoD et fidélité US-014 | 1h | TASK-176 |

**Total estimé** : 14h

## US-015 : Demander un arbitrage et y répondre (Epic EPIC-003, 5 points)

| ID | Type | Tâche | Estimation | Dépend de |
|----|------|-------|------------|-----------|
| TASK-178 | [DOC] | Maquette de la demande d'arbitrage et de la réponse du DP | 2,5h | TASK-126 |
| TASK-179 | [DB] | Table arbitrage | 1h | - |
| TASK-180 | [BE] | Demander et trancher un arbitrage | 2,5h | TASK-179 |
| TASK-181 | [BE] | API des arbitrages et voter | 1,5h | TASK-180 |
| TASK-182 | [FE-WEB] | Formulaire DemandeArbitrage et arbitrage sur la fiche | 2,5h | TASK-178, TASK-181 |
| TASK-183 | [FE-WEB] | Bloc arbitrages de l'accueil du directeur et réponse | 2,5h | TASK-178, TASK-181 |
| TASK-184 | [TEST] | Behat arbitrage et parité écran/API | 2h | TASK-182, TASK-183 |
| TASK-185 | [REV] | Revue DoD et fidélité US-015 | 1h | TASK-184 |

**Total estimé** : 15,5h

## US-022 : Graphiques ECharts lisibles avec tableau de données (Epic EPIC-005, 5 points)

| ID | Type | Tâche | Estimation | Dépend de |
|----|------|-------|------------|-----------|
| TASK-186 | [DOC] | Écarts admis des graphiques | 0,5h | TASK-126 |
| TASK-187 | [DB] | Préférence theme_graphiques | 1h | - |
| TASK-188 | [BE] | API de la préférence graphiques sombres | 1h | TASK-187 |
| TASK-189 | [OPS] | ECharts servi par AssetMapper sans CDN | 1,5h | - |
| TASK-190 | [FE-WEB] | Composant Graphique, contrôleur Stimulus et tableau de données | 4h | TASK-186, TASK-188, TASK-189 |
| TASK-191 | [TEST] | Behat, contrastes et rendu sans JavaScript | 2h | TASK-190 |
| TASK-192 | [REV] | Revue DoD, fidélité US-022 et démonstration du sprint | 1h | TASK-191 |

**Total estimé** : 11h

## Tâches techniques transverses

| ID | Type | Tâche | Estimation | Dépend de |
|----|------|-------|------------|-----------|
| TASK-125 | [OPS] | Worktrees des lanes créés depuis la branche du sprint | 1,5h | - |
| TASK-126 | [OPS] | Aperçu HTTP partagé avec les workers | 2h | - |
| TASK-127 | [DOC] | Phrases Behat préfixées par écran et contrôle d'unicité | 1h | - |
| TASK-128 | [OPS] | Rendre verifier-avant-push.sh réellement exécutable, assets compris | 2,5h | - |

**Total estimé** : 7h

## Graphe de dépendances

```mermaid
graph TD
    TASK-126 --> TASK-129
    TASK-129 --> TASK-130
    TASK-129 --> TASK-131
    TASK-129 --> TASK-132
    TASK-132 --> TASK-133
    TASK-131 --> TASK-134
    TASK-130 --> TASK-135
    TASK-131 --> TASK-135
    TASK-133 --> TASK-135
    TASK-134 --> TASK-135
    TASK-135 --> TASK-136
    TASK-126 --> TASK-137
    TASK-138 --> TASK-139
    TASK-138 --> TASK-140
    TASK-139 --> TASK-141
    TASK-137 --> TASK-142
    TASK-139 --> TASK-142
    TASK-140 --> TASK-143
    TASK-141 --> TASK-143
    TASK-142 --> TASK-143
    TASK-143 --> TASK-144
    TASK-126 --> TASK-145
    TASK-146 --> TASK-147
    TASK-146 --> TASK-148
    TASK-145 --> TASK-149
    TASK-148 --> TASK-149
    TASK-147 --> TASK-150
    TASK-149 --> TASK-150
    TASK-150 --> TASK-151
    TASK-126 --> TASK-152
    TASK-153 --> TASK-154
    TASK-153 --> TASK-155
    TASK-154 --> TASK-155
    TASK-152 --> TASK-156
    TASK-155 --> TASK-156
    TASK-156 --> TASK-157
    TASK-157 --> TASK-158
    TASK-152 --> TASK-159
    TASK-153 --> TASK-160
    TASK-160 --> TASK-161
    TASK-155 --> TASK-161
    TASK-161 --> TASK-162
    TASK-159 --> TASK-163
    TASK-156 --> TASK-163
    TASK-161 --> TASK-163
    TASK-162 --> TASK-164
    TASK-163 --> TASK-164
    TASK-164 --> TASK-165
    TASK-153 --> TASK-166
    TASK-166 --> TASK-167
    TASK-154 --> TASK-167
    TASK-152 --> TASK-168
    TASK-156 --> TASK-168
    TASK-167 --> TASK-168
    TASK-168 --> TASK-169
    TASK-169 --> TASK-170
    TASK-126 --> TASK-171
    TASK-172 --> TASK-173
    TASK-173 --> TASK-174
    TASK-171 --> TASK-175
    TASK-174 --> TASK-175
    TASK-175 --> TASK-176
    TASK-176 --> TASK-177
    TASK-126 --> TASK-178
    TASK-179 --> TASK-180
    TASK-180 --> TASK-181
    TASK-178 --> TASK-182
    TASK-181 --> TASK-182
    TASK-178 --> TASK-183
    TASK-181 --> TASK-183
    TASK-182 --> TASK-184
    TASK-183 --> TASK-184
    TASK-184 --> TASK-185
    TASK-126 --> TASK-186
    TASK-187 --> TASK-188
    TASK-186 --> TASK-190
    TASK-188 --> TASK-190
    TASK-189 --> TASK-190
    TASK-190 --> TASK-191
    TASK-191 --> TASK-192
```

Chemin critique : TASK-126 (aperçu partagé) → TASK-152 (maquette du point) → US-011 (TASK-153 à 156) → US-012 et US-013. Les maquettes TASK-171 (fil de notes) et TASK-178 (arbitrage) doivent être validées par le PO avant TASK-175, TASK-182 et TASK-183.

## Répartition par couche

| Type | Tâches | Heures |
|------|--------|--------|
| [OPS] | 4 | 7,5h |
| [DB] | 8 | 10h |
| [BE] | 16 | 32h |
| [FE-WEB] | 13 | 32h |
| [TEST] | 9 | 17,5h |
| [DOC] | 9 | 11h |
| [REV] | 9 | 8h |

## Conventions

- ID `TASK-[NNN]`, taille 0,5 h à 8 h, un responsable par tâche, au plus 2 tâches en cours.
- Statuts dans `.bmad/sprint-status.yaml` : `to-do | in-progress | done | blocked`.
- Une tâche est terminée quand ses critères de validation et sa DoD sont cochés.
