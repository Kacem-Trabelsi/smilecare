<?php

namespace App\DataFixtures;

use App\Entity\Avis;
use App\Entity\CategorieSoin;
use App\Entity\Facture;
use App\Entity\Message;
use App\Entity\Praticien;
use App\Entity\RendezVous;
use App\Entity\Service;
use App\Entity\User;
use Doctrine\Bundle\FixturesBundle\Fixture;
use Doctrine\Persistence\ObjectManager;
use Symfony\Component\PasswordHasher\Hasher\UserPasswordHasherInterface;

class AppFixtures extends Fixture
{
    public function __construct(private readonly UserPasswordHasherInterface $passwordHasher)
    {
    }

    public function load(ObjectManager $manager): void
    {
        // 1. Utilisateurs (Admin + Secrétaire + Docteurs + Patients)
        $admin = (new User())
            ->setEmail('admin@smilecare.fr')
            ->setPrenom('Admin')
            ->setNom('SmileCare')
            ->setTelephone('01 42 00 00 01')
            ->setRoles(['ROLE_ADMIN'])
            ->setIsActive(true);
        $admin->setPassword($this->passwordHasher->hashPassword($admin, 'Admin1234!'));
        $manager->persist($admin);

        $secretaire = (new User())
            ->setEmail('secretaire@smilecare.fr')
            ->setPrenom('Inès')
            ->setNom('Khelifi')
            ->setTelephone('01 42 00 00 02')
            ->setRoles(['ROLE_SECRETAIRE'])
            ->setIsActive(true);
        $secretaire->setPassword($this->passwordHasher->hashPassword($secretaire, 'Secretaire1234!'));
        $manager->persist($secretaire);

        $secretaire2 = (new User())
            ->setEmail('sec2@smilecare.fr')
            ->setPrenom('Meriem')
            ->setNom('Ben Salah')
            ->setTelephone('01 42 00 00 03')
            ->setRoles(['ROLE_SECRETAIRE'])
            ->setIsActive(true);
        $secretaire2->setPassword($this->passwordHasher->hashPassword($secretaire2, 'Sec1234!'));
        $manager->persist($secretaire2);

        $patient1 = (new User())
            ->setEmail('patient@smilecare.fr')
            ->setPrenom('Sarah')
            ->setNom('Benali')
            ->setTelephone('06 11 22 33 44')
            ->setAdresse('14 Rue de la Paix, Paris')
            ->setRoles(['ROLE_USER'])
            ->setIsActive(true);
        $patient1->setPassword($this->passwordHasher->hashPassword($patient1, 'Patient1234!'));
        $manager->persist($patient1);

        $patient2 = (new User())
            ->setEmail('youssef.trabelsi@exemple.fr')
            ->setPrenom('Youssef')
            ->setNom('Trabelsi')
            ->setTelephone('06 55 44 33 22')
            ->setAdresse('8 Avenue Victor Hugo, Lyon')
            ->setRoles(['ROLE_USER'])
            ->setIsActive(true);
        $patient2->setPassword($this->passwordHasher->hashPassword($patient2, 'Patient1234!'));
        $manager->persist($patient2);

        // Patient inscrit en attente de validation par le secrétariat
        $patientPending = (new User())
            ->setEmail('nouveau.patient@exemple.fr')
            ->setPrenom('Amine')
            ->setNom('Gharbi')
            ->setTelephone('06 99 88 77 66')
            ->setAdresse('22 Boulevard Pasteur, Paris')
            ->setRoles(['ROLE_USER'])
            ->setIsActive(false);
        $patientPending->setPassword($this->passwordHasher->hashPassword($patientPending, 'Patient1234!'));
        $manager->persist($patientPending);

        // 2. Catégories de soins
        $catData = [
            ['Soins préventifs', 'soins-preventifs', 'bi-shield-plus', 'Bilan complet, détartrage et prévention bucco-dentaire.'],
            ['Esthétique dentaire', 'esthetique-dentaire', 'bi-stars', 'Blanchiment professionnel, facettes et harmonisation du sourire.'],
            ['Implantologie', 'implantologie', 'bi-heart-pulse', 'Remplacement durable des dents par implants en titane biocompatible.'],
            ['Orthodontie', 'orthodontie', 'bi-sliders', 'Alignement dentaire par gouttières transparentes ou bagues.'],
            ['Endodontie', 'endodontie', 'bi-bandaid', 'Traitement des racines et soins conservateurs sans douleur.'],
        ];

        $categories = [];
        foreach ($catData as [$nom, $slug, $icone, $desc]) {
            $cat = (new CategorieSoin())
                ->setNom($nom)
                ->setSlug($slug)
                ->setIcone($icone)
                ->setDescription($desc);
            $manager->persist($cat);
            $categories[$slug] = $cat;
        }

        // 3. Services dentaires
        $servicesData = [
            ['Bilan dentaire & Détartrage complet', 'Examen bucco-dentaire approfondi avec radiographie panoramique si nécessaire, détartrage ultrasonique et polissage.', '65.00', 30, 'soins-preventifs', 'demo-detartrage.jpg'],
            ['Blanchiment dentaire au fauteuil', 'Éclaircissement sécurisé des dents sous contrôle clinique avec gel haute tolérance pour un gain de plusieurs teintes.', '290.00', 60, 'esthetique-dentaire', 'demo-blanchiment.jpg'],
            ['Pose d\'implant dentaire en titane', 'Intervention chirurgicale guidée sous anesthésie locale pour remplacer une dent manquante de façon pérenne.', '950.00', 90, 'implantologie', 'demo-implant.jpg'],
            ['Consultation d\'orthodontie invisible', 'Empreinte optique 3D et plan de traitement personnalisé par aligneurs transparents amovibles.', '80.00', 45, 'orthodontie', 'demo-orthodontie.jpg'],
            ['Traitement d\'une carie & Composite', 'Nettoyage complet de la lésion carieuse et restauration esthétique en résine composite teinte naturelle.', '95.00', 40, 'soins-preventifs', 'demo-carie.jpg'],
            ['Dévitalisation & Soin endodontique', 'Traitement canalaire complet sous microscope et anesthésie locale pour préserver votre dent naturelle.', '180.00', 60, 'endodontie', 'demo-endodontie.jpg'],
        ];

        $services = [];
        foreach ($servicesData as [$titre, $desc, $tarif, $duree, $catSlug, $image]) {
            $s = (new Service())
                ->setTitre($titre)
                ->setDescription($desc)
                ->setTarif($tarif)
                ->setDureeMinutes($duree)
                ->setCategorie($categories[$catSlug])
                ->setImage($image)
                ->setIsDisponible(true);
            $manager->persist($s);
            $services[] = $s;
        }

        // 4. Praticiens & comptes Docteurs associés
        $praticiensData = [
            ['Nadia', 'Amrani', 'Chirurgien-dentiste & Implantologie', 'n.amrani@smilecare.fr', '01 42 00 01 10', 'Diplômée de la faculté de Paris, 12 ans d\'expérience en chirurgie implantaire et prothèse fixe.', 'demo-amrani.jpg'],
            ['Karim', 'Mansouri', 'Orthodontiste', 'k.mansouri@smilecare.fr', '01 42 00 01 11', 'Spécialiste en orthodontie adulte et enfant, expert en aligneurs invisibles 3D.', null],
            ['Claire', 'Moreau', 'Esthétique & Endodontie', 'c.moreau@smilecare.fr', '01 42 00 01 12', 'Prise en charge douce et attentive pour l\'esthétique du sourire et les soins conservateurs.', null],
        ];

        $praticiens = [];
        $docteurUsers = [];
        foreach ($praticiensData as [$prenom, $nom, $spec, $email, $tel, $bio, $photo]) {
            $docUser = (new User())
                ->setEmail($email)
                ->setPrenom($prenom)
                ->setNom($nom)
                ->setTelephone($tel)
                ->setRoles(['ROLE_DOCTEUR'])
                ->setIsActive(true);
            $docUser->setPassword($this->passwordHasher->hashPassword($docUser, 'Docteur1234!'));
            $manager->persist($docUser);
            $docteurUsers[] = $docUser;

            $p = (new Praticien())
                ->setPrenom($prenom)
                ->setNom($nom)
                ->setSpecialite($spec)
                ->setEmail($email)
                ->setTelephone($tel)
                ->setBio($bio)
                ->setPhoto($photo)
                ->setCompteUtilisateur($docUser)
                ->setIsDisponible(true);
            $manager->persist($p);
            $praticiens[] = $p;
        }

        // 5. Rendez-vous & Factures de démonstration
        $rdv1 = (new RendezVous())
            ->setClient($patient1)
            ->setService($services[0])
            ->setPraticien($praticiens[2])
            ->setDateHeure(new \DateTimeImmutable('-5 days 10:00'))
            ->setStatut(RendezVous::STATUT_TERMINE)
            ->setPrixTotal($services[0]->getTarif())
            ->setNotesPatient('Contrôle annuel.');
        $manager->persist($rdv1);

        $fac1 = (new Facture())
            ->setRendezVous($rdv1)
            ->setMontant($rdv1->getPrixTotal())
            ->setStatut(Facture::STATUT_PAYEE)
            ->setModePaiement('carte')
            ->setDatePaiement(new \DateTimeImmutable('-5 days 10:45'));
        $manager->persist($fac1);

        $rdv2 = (new RendezVous())
            ->setClient($patient1)
            ->setService($services[1])
            ->setPraticien($praticiens[2])
            ->setDateHeure(new \DateTimeImmutable('+3 days 14:30'))
            ->setStatut(RendezVous::STATUT_CONFIRME)
            ->setPrixTotal($services[1]->getTarif());
        $manager->persist($rdv2);

        $fac2 = (new Facture())
            ->setRendezVous($rdv2)
            ->setMontant($rdv2->getPrixTotal())
            ->setStatut(Facture::STATUT_IMPAYEE);
        $manager->persist($fac2);

        $rdv3 = (new RendezVous())
            ->setClient($patient2)
            ->setService($services[3])
            ->setPraticien($praticiens[1])
            ->setDateHeure(new \DateTimeImmutable('+6 days 09:30'))
            ->setStatut(RendezVous::STATUT_EN_ATTENTE)
            ->setPrixTotal($services[3]->getTarif())
            ->setNotesPatient('Souhaite un devis pour aligneurs.');
        $manager->persist($rdv3);

        // 6. Avis patients
        $avis1 = (new Avis())
            ->setAuteur($patient1)
            ->setService($services[0])
            ->setNote(5)
            ->setCommentaire('Accueil chaleureux, cabinet très propre et détartrage sans aucune douleur.')
            ->setEstApprouve(true);
        $manager->persist($avis1);

        $avis2 = (new Avis())
            ->setAuteur($patient2)
            ->setService($services[3])
            ->setNote(5)
            ->setCommentaire('Explications très claires du Dr. Mansouri sur le traitement par gouttières.')
            ->setEstApprouve(true);
        $manager->persist($avis2);

        // 7. Messages instantanés / Mailing interne (Patient <-> Secrétaire <-> Docteurs)
        $m1 = (new Message())
            ->setExpediteur($patient1)
            ->setDestinataire($secretaire)
            ->setSujet('Confirmation horaire blanchiment')
            ->setContenu('Bonjour Inès, est-il possible d\'arriver 10 minutes avant mon rendez-vous de blanchiment ?')
            ->setEstLu(true)
            ->setCreatedAt(new \DateTimeImmutable('-2 hours'));
        $manager->persist($m1);

        $m2 = (new Message())
            ->setExpediteur($secretaire)
            ->setDestinataire($patient1)
            ->setParent($m1)
            ->setSujet('Re: Confirmation horaire blanchiment')
            ->setContenu('Bonjour Sarah, oui bien sûr ! Nous vous accueillerons dès 14h20 avec plaisir.')
            ->setEstLu(false)
            ->setCreatedAt(new \DateTimeImmutable('-1 hour 40 minutes'));
        $manager->persist($m2);

        $m3 = (new Message())
            ->setExpediteur($patient1)
            ->setDestinataire($docteurUsers[2]) // Dr. Claire Moreau
            ->setSujet('Sensibilité avant séance esthétique')
            ->setContenu('Bonjour Dr. Moreau, dois-je éviter le café avant le blanchiment au fauteuil ?')
            ->setEstLu(true)
            ->setCreatedAt(new \DateTimeImmutable('-1 hour'));
        $manager->persist($m3);

        $m4 = (new Message())
            ->setExpediteur($docteurUsers[2])
            ->setDestinataire($patient1)
            ->setParent($m3)
            ->setSujet('Re: Sensibilité avant séance esthétique')
            ->setContenu('Bonjour Sarah, un brossage doux suffit avant la séance, l\'éviction du café est surtout recommandée pendant les 48h suivantes.')
            ->setEstLu(false)
            ->setCreatedAt(new \DateTimeImmutable('-45 minutes'));
        $manager->persist($m4);

        $m5 = (new Message())
            ->setExpediteur($secretaire)
            ->setDestinataire($docteurUsers[1]) // Dr. Karim Mansouri
            ->setSujet('Nouveau dossier orthodontie')
            ->setContenu('Bonjour Dr. Mansouri, M. Youssef Trabelsi demande une consultation pour aligneurs 3D.')
            ->setEstLu(false)
            ->setCreatedAt(new \DateTimeImmutable('-30 minutes'));
        $manager->persist($m5);

        $m6 = (new Message())
            ->setExpediteur($patient2)
            ->setDestinataire($secretaire)
            ->setSujet('Devis mutuelle')
            ->setContenu('Bonjour, pouvez-vous préparer mon devis d\'orthodontie pour ma mutuelle ? Merci !')
            ->setEstLu(false)
            ->setCreatedAt(new \DateTimeImmutable('-15 minutes'));
        $manager->persist($m6);

        $manager->flush();
    }
}
