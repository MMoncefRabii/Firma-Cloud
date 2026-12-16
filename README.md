# 🌿 Firma
<p align="center">
<img src="https://github.com/user-attachments/assets/6d49a4eb-6bda-4e2d-b723-8a26115f5906" alt="LOGO" width="200"/>
</p>

## 📌 Description

**🌾 Firma** est une application hybride (site web développé avec Symfony et une application desktop en JavaFX) conçue pour accompagner et faciliter le quotidien des acteurs du secteur agricole. Ce projet académique a été réalisé à **Esprit School of Engineering**.

Elle combine des fonctionnalités de **gestion de production agricole**, de **bilan financier**, de **suivi de projets avec tâches**, et de **commerce électronique agricole**, dans le but de moderniser l’agriculture à travers une plateforme unifiée.

Elle vise principalement à :
- 👨‍🌾 **Servir les agriculteurs** : en leur permettant de gérer efficacement leurs ressources, productions, projets agricoles (avec tâches), bilans financiers, infrastructures, etc. Ils peuvent également commander des produits et mettre en vente leurs propres produits dans la boutique intégrée.
- 🧑‍💼 **Servir les clients** : qui peuvent accéder à une boutique contenant des produits agricoles de qualité à des prix raisonnables.
- 🏪 **Servir les fournisseurs** : en leur offrant un espace pour mettre en vente leurs produits et atteindre directement les agriculteurs ou les clients.

✨ Grâce à **Firma**, les utilisateurs bénéficient d’un environnement unifié, intuitif et moderne pour **centraliser la gestion agricole**, **améliorer la productivité** et **favoriser les échanges dans le domaine agri-tech**.

## ✨ Fonctionnalités principales

- ✅ Gestion des cultures, projets agricoles et tâches associées.
- ✅ Suivi des dépenses, revenus et calcul automatique de la rentabilité, avec conversion de devises et recommandations d’irrigation intelligentes basées sur la météo.
- ✅ Vente et achat de produits via une boutique e-commerce intégrée , avec suggestions personnalisées de produits.
- ✅ Organisatides ressources et des productions grâce à une IA capable de détecter l’état des plantes, accompagnée d’un chatbot conversationnel donnant des conseils agricoles adaptés.
- ✅ Réservation des équipements agricoles et assurer la maintenance des infrastructures facilement.
- ✅ Interface web responsive développée avec Symfony et Bootstrap.
- ✅ Application desktop JavaFX pour les agriculteurs.
- ✅ Intégration de PHPMyAdmin pour la gestion de base de données.
- ✅ Système de filtrage des investisseurs selon des critères agricoles.


 ## 🤖 Partie intelligente : intégration Arduino

 **Firma** intègre une composante **intelligente** basée sur Arduino, qui permet une meilleure gestion des ressources naturelles grâce à :
- 🌡️ **Capteurs de température** pour surveiller les conditions climatiques.
- 💧 **Capteurs d'humidité du sol** pour optimiser l’irrigation.
- 🚰 **Capteurs de niveau d’eau** pour prévenir les pénuries ou les débordements.

Cette automatisation aide les agriculteurs à prendre des décisions basées sur des données réelles, réduisant le gaspillage et favorisant une agriculture de précision.

## 🌍 Objectifs de Développement Durable (ODD)
  
**Firma** s’inscrit dans une démarche de développement durable et soutient plusieurs **Objectifs de Développement Durable (ODD)** définis par l’ONU :

- **🥗 ODD 2 - Faim Zéro**  
  En facilitant la gestion des productions agricoles et l’accès à des produits agricoles de qualité, Firma contribue à la sécurité alimentaire et à la lutte contre la faim.

- **💼 ODD 8 - Travail décent et croissance économique**  
  Firma favorise l’autonomisation des agriculteurs, des fournisseurs et des commerçants, encourageant une activité économique durable et la création d’emplois dans le secteur agricole.

- **🏗️ ODD 9 - Industrie, innovation et infrastructure**  
  Le projet intègre des technologies modernes (Symfony, JavaFX, PHPMyAdmin) pour digitaliser l’agriculture, moderniser les processus, et connecter les acteurs du secteur à une infrastructure intelligente.

- **🔄 ODD 12 - Consommation et production responsables**  
  Grâce à la gestion optimisée des ressources, à la boutique intégrée et à la traçabilité des produits, Firma encourage une consommation et une production durables.

- **🌡️ ODD 13 - Mesures relatives à la lutte contre les changements climatiques**  
  En permettant une meilleure gestion agricole, Firma aide à limiter le gaspillage, optimiser l'utilisation des ressources et contribuer à une agriculture plus respectueuse de l’environnement.
<p align="center">
<img src="https://github.com/user-attachments/assets/e914f066-bc9e-40dd-86ea-7283a75fb620" alt="image" width="150"/>
<img src="https://github.com/user-attachments/assets/e081cfa7-ddd1-4228-9438-d717d2fc2abe" alt="image" width="150"/>
<img src="https://github.com/user-attachments/assets/4f5fb33d-c59e-4b94-9614-0f63ed8f3616" alt="image" width="150"/>
<img src="https://github.com/user-attachments/assets/bee077e1-e0bf-4d87-b4b3-d03cb587219a" alt="image" width="150"/>
<img src="https://github.com/user-attachments/assets/93776116-be7d-4804-81b1-4b92c9b4831b" alt="image" width="150"/>
</p>

## ⚙️ Installation
### 🌐 Partie Web (Symfony)
1. Cloner le dépôt :  
   `git clone https://github.com/mallekh/Firma.git
2. Installer les dépendances :  
   `composer install`
3. Configurer la base de données MySQL via PHPMyAdmin.
4. Lancer le serveur local :  
   `symfony serve`

### Cycle de vie des comptes

Les comptes archivés peuvent être restaurés par leur propriétaire via le lien envoyé à l'adresse e-mail du compte pendant les 90 jours suivant l'archivage. Après ce délai, la commande `php bin/console app:users:purge-expired-archived` supprime les données personnelles et privées, et conserve les commandes ou réservations partagées en anonymisant leur propriétaire. Les fichiers téléversés privés sont également supprimés; les échecs de suppression sont conservés pour une nouvelle tentative lors de la prochaine exécution.

Pour automatiser la purge, planifiez cette commande une fois par jour avec le planificateur du serveur (par exemple, une tâche cron quotidienne ou une tâche planifiée Windows). Exemple cron, à adapter au chemin d'installation :

```cron
15 2 * * * cd /path/to/Firma-Cloud && php bin/console app:users:purge-expired-archived
```

La migration refuse les comptes qui sont simultanément bannis et archivés, car ces deux états ne peuvent pas être représentés ensemble par le nouveau statut unique. Résolvez ces cas avant d'appliquer la migration.

## 🧰 Technologies utilisées

![PHPMyAdmin](https://img.shields.io/badge/PHPMyAdmin-6C78AF?style=for-the-badge&logo=mysql&logoColor=white)
![Symfony](https://img.shields.io/badge/Symfony-000000?style=for-the-badge&logo=symfony&logoColor=white)
![Bootstrap](https://img.shields.io/badge/Bootstrap-7952B3?style=for-the-badge&logo=bootstrap&logoColor=white)

- 🛢️ **PHPMyAdmin** : Outil de gestion de base de données MySQL via une interface web.
- 🧩 **Symfony** : Framework PHP utilisé pour le développement de la partie web de l'application.
- 🎨 **Bootstrap** : Framework CSS utilisé pour le design responsive de l’interface.

## 🔗 Liens entre les projets

- 📱 Partie application Java : [https://github.com/mallekh/Firma-desktop](https://github.com/mallekh/Firma-desktop)

## 👥 Équipe de développement

- 💡 Projet conçu par l’équipe **ByteShifters**
- 👨‍💻 Développeurs : [Adrian Salvador], [Ines Moalla], [Moncef Rabii Mallekh], [Lina Mhiri], [Mohamed Amine Ben Mhammed], [Ranim Ajlani]
- 🎓 Ce projet a été développé dans le cadre d’un projet académique à **Esprit School of Engineering**.
