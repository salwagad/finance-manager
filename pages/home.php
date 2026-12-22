<?php
require_once '../includes/functions.php';
?>
<!DOCTYPE html>
<html lang="fr">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Smart Finance Manager — Gestion financière multi-entreprises</title>
    <link rel="stylesheet" href="../assets/css/style.css">
    <link href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.0.0/css/all.min.css" rel="stylesheet">
</head>
<body class="home-page">

    <!-- ================= NAVBAR ================= -->
    <nav class="navbar home-navbar">
        <div class="nav-brand">
            <span class="brand-logo"><i class="fas fa-chart-line"></i></span>
            <span class="brand-text">Smart<span>Finance</span>Manager</span>
        </div>
        <ul class="nav-menu home-nav-links">
            <li><a href="#accueil"><i class="fas fa-home"></i> Accueil</a></li>
            <li><a href="#apropos"><i class="fas fa-info-circle"></i> À propos</a></li>
            <li><a href="#fonctionnalites"><i class="fas fa-th-large"></i> Fonctionnalités</a></li>
            <li><a href="login.php" class="btn btn-primary btn-sm"><i class="fas fa-sign-in-alt"></i> Connexion</a></li>
            <li><a href="register.php" class="btn btn-success btn-sm"><i class="fas fa-building"></i> Créer mon entreprise</a></li>
        </ul>
    </nav>

    <!-- ================= HERO ================= -->
    <header class="hero" id="accueil">
        <div class="hero-shape shape-1"></div>
        <div class="hero-shape shape-2"></div>
        <div class="hero-content">
            <span class="hero-badge"><i class="fas fa-star"></i> La solution financière pour vos entreprises</span>
            <h1>Pilotez vos finances<br>en toute <span class="hero-brand">simplicité</span></h1>
            <p class="hero-subtitle">Smart Finance Manager</p>
            <p class="hero-text">
                Une seule plateforme pour gérer vos factures, paiements, dépenses, revenus et échéances.
                Chaque entreprise dispose de son espace isolé, sécurisé et collaboratif.
            </p>
            <div class="hero-actions">
                <a href="register.php" class="btn btn-success btn-lg"><i class="fas fa-rocket"></i> Démarrer gratuitement</a>
                <a href="login.php" class="btn btn-outline btn-lg"><i class="fas fa-sign-in-alt"></i> Se connecter</a>
            </div>

            <div class="hero-stats">
                <div class="hero-stat">
                    <div class="stat-num"><i class="fas fa-building"></i> Multi</div>
                    <div class="stat-label">entreprises</div>
                </div>
                <div class="hero-stat">
                    <div class="stat-num"><i class="fas fa-shield-alt"></i> 100%</div>
                    <div class="stat-label">isolées & sécurisées</div>
                </div>
                <div class="hero-stat">
                    <div class="stat-num"><i class="fas fa-users"></i> Équipe</div>
                    <div class="stat-label">collaborative</div>
                </div>
                <div class="hero-stat">
                    <div class="stat-num"><i class="fas fa-chart-bar"></i> Temps réel</div>
                    <div class="stat-label">tableau de bord</div>
                </div>
            </div>
        </div>
    </header>

    <main class="container">

        <!-- ================= À PROPOS ================= -->
        <section class="about" id="apropos">
            <span class="section-kicker">POURQUOI NOUS CHOISIR</span>
            <h2>Une gestion financière <span class="accent">claire et centralisée</span></h2>
            <p>
                Smart Finance Manager est une application web pensée pour les dirigeants, comptables,
                secrétaires et employés de TPE/PME. Factures, encaissements, dépenses, revenus et échéances
                sont réunis dans un tableau de bord intuitif qui vous offre une vision instantanée de votre activité.
            </p>
            <p>
                Simple à utiliser et conçue pour l'efficacité, l'application vous permet de suivre vos indicateurs
                financiers en temps réel, de ne manquer aucune échéance et de conserver un historique complet
                de toutes vos opérations — dans un espace strictement isolé pour chaque entreprise.
            </p>

            <div class="about-points">
                <div class="about-point">
                    <div class="point-icon blue"><i class="fas fa-bolt"></i></div>
                    <div>
                        <h4>Simple & rapide</h4>
                        <p>Une interface intuitive qui vous fait gagner du temps chaque jour.</p>
                    </div>
                </div>
                <div class="about-point">
                    <div class="point-icon green"><i class="fas fa-shield-alt"></i></div>
                    <div>
                        <h4>Sécurisée</h4>
                        <p>Comptes protégés, rôles distincts et traçabilité des actions.</p>
                    </div>
                </div>
                <div class="about-point">
                    <div class="point-icon purple"><i class="fas fa-chart-line"></i></div>
                    <div>
                        <h4>Vision globale</h4>
                        <p>Tous vos indicateurs réunis sur un seul tableau de bord.</p>
                    </div>
                </div>
                <div class="about-point">
                    <div class="point-icon orange"><i class="fas fa-layer-group"></i></div>
                    <div>
                        <h4>Multi-entreprises</h4>
                        <p>Chaque entreprise possède son espace indépendant et isolé.</p>
                    </div>
                </div>
            </div>
        </section>

        <!-- ================= FONCTIONNALITÉS ================= -->
        <section class="features" id="fonctionnalites">
            <span class="section-kicker">CE QUE NOUS OFFRONS</span>
            <h2>Des fonctionnalités <span class="accent">pensées pour vous</span></h2>
            <p class="features-intro">Tout ce qu'il faut pour piloter vos finances au quotidien.</p>
            <div class="features-grid">
                <div class="feature-card">
                    <div class="feature-icon blue"><i class="fas fa-chart-pie"></i></div>
                    <h3>Tableau de bord</h3>
                    <p>Vue d'ensemble des indicateurs : factures, encaissements, dépenses et bénéfice.</p>
                </div>
                <div class="feature-card">
                    <div class="feature-icon indigo"><i class="fas fa-file-invoice"></i></div>
                    <h3>Gestion des factures</h3>
                    <p>Créez, modifiez, filtrez et suivez vos factures avec leurs statuts et types de paiement.</p>
                </div>
                <div class="feature-card">
                    <div class="feature-icon green"><i class="fas fa-money-bill-wave"></i></div>
                    <h3>Encaissements</h3>
                    <p>Enregistrez les paiements avec type et numéro de pièce, et suivez l'historique.</p>
                </div>
                <div class="feature-card">
                    <div class="feature-icon red"><i class="fas fa-arrow-down"></i></div>
                    <h3>Dépenses</h3>
                    <p>Listez et contrôlez vos sorties d'argent avec le nom du créateur.</p>
                </div>
                <div class="feature-card">
                    <div class="feature-icon teal"><i class="fas fa-arrow-up"></i></div>
                    <h3>Revenus</h3>
                    <p>Suivez vos entrées d'argent et gardez une trésorerie saine.</p>
                </div>
                <div class="feature-card">
                    <div class="feature-icon orange"><i class="fas fa-clock"></i></div>
                    <h3>Échéances & retards</h3>
                    <p>Ne manquez plus aucune échéance grâce au suivi dédié.</p>
                </div>
                <div class="feature-card">
                    <div class="feature-icon purple"><i class="fas fa-users"></i></div>
                    <h3>Équipe & rôles</h3>
                    <p>Admin, comptable, secrétaire et employé : chacun avec les bons droits.</p>
                </div>
                <div class="feature-card">
                    <div class="feature-icon blue"><i class="fas fa-layer-group"></i></div>
                    <h3>Espaces indépendants</h3>
                    <p>Chaque entreprise ne voit que ses propres données financières.</p>
                </div>
                <div class="feature-card">
                    <div class="feature-icon indigo"><i class="fas fa-history"></i></div>
                    <h3>Journal d'activité</h3>
                    <p>Historique complet des actions pour une traçabilité totale.</p>
                </div>
            </div>
        </section>

        <!-- ================= CTA ================= -->
        <section class="cta">
            <div class="cta-glow"></div>
            <i class="fas fa-rocket cta-icon"></i>
            <h2>Prêt à simplifier la gestion de vos finances ?</h2>
            <p>Rejoignez Smart Finance Manager et pilotez votre trésorerie en toute sérénité.</p>
            <div class="cta-actions">
                <a href="register.php" class="btn btn-light btn-lg"><i class="fas fa-building"></i> Créer mon entreprise</a>
                <a href="login.php" class="btn btn-outline btn-lg"><i class="fas fa-sign-in-alt"></i> Se connecter</a>
            </div>
        </section>
    </main>

    <footer>
        <div class="footer-inner">
            <div class="footer-brand">
                <span class="brand-logo"><i class="fas fa-chart-line"></i></span>
                <span>Smart Finance Manager</span>
            </div>
            <p>&copy; 2026 Smart Finance Manager. Tous droits réservés.</p>
        </div>
    </footer>

    <script src="../assets/js/script.js"></script>
</body>
</html>
