<?php

declare(strict_types=1);

namespace App\Kaffeebetrieb\Infrastructure\Doctrine;

use App\Kaffeebetrieb\Domain\GleichzeitigGeaendert;
use App\Kaffeebetrieb\Domain\Maschine;
use App\Kaffeebetrieb\Domain\MaschineNichtGefunden;
use App\Kaffeebetrieb\Domain\MaschinenKennung;
use App\Kaffeebetrieb\Domain\MaschinenRepository;
use Doctrine\DBAL\Exception\UniqueConstraintViolationException;
use Doctrine\ORM\EntityManagerInterface;
use Doctrine\ORM\OptimisticLockException;

final readonly class DoctrineMaschinenRepository implements MaschinenRepository
{
    public function __construct(private EntityManagerInterface $entityManager)
    {
    }

    public function hole(MaschinenKennung $kennung): Maschine
    {
        return $this->entityManager->find(Maschine::class, $kennung) ?? throw MaschineNichtGefunden::mit($kennung);
    }

    public function alle(): array
    {
        return array_values($this->entityManager->getRepository(Maschine::class)->findBy([], ['kennung' => 'ASC']));
    }

    public function gibt(MaschinenKennung $kennung): bool
    {
        return $this->entityManager->find(Maschine::class, $kennung) !== null;
    }

    /** Maschine und Verlaufszeilen werden in einer Transaktion gespeichert; danach ist der EntityManager nach einem Fehler geschlossen. */
    public function speichere(Maschine $maschine): void
    {
        $this->stelleSicherDassNurDieseMaschineGeaendertIst($maschine);

        try {
            $this->entityManager->wrapInTransaction(function () use ($maschine): void {
                $this->entityManager->persist($maschine);
                $ohneAenderung = !$this->entityManager->getUnitOfWork()->isEntityScheduled($maschine);
                $this->entityManager->flush();
                if ($ohneAenderung) {
                    $this->pruefeUndErhoeheVersion($maschine);
                }
                foreach ($maschine->ereignisseAbholen() as $bezug) {
                    $this->entityManager->getConnection()->insert(VerlaufTabelle::NAME, [
                        'kennung' => $bezug->kennung->wert,
                        'getraenk' => $bezug->getraenk->value,
                        'bezogen_von' => $bezug->bezogenVon->wert,
                        'bezogen_am' => $bezug->bezogenAm->format(VerlaufTabelle::ZEITFORMAT),
                    ]);
                }
            });
        } catch (OptimisticLockException|UniqueConstraintViolationException $e) {
            throw GleichzeitigGeaendert::bei($maschine->kennung(), $e);
        }
    }

    /**
     * flush() schreibt alle Änderungen des EntityManagers, die Verlaufszeilen gibt es aber nur für die übergebene
     * Maschine. Eine Maschine pro Transaktion: sonst würde eine fremde Maschine ohne ihren Verlauf gespeichert.
     * Die Prüfung hat die Maschine schon registriert und Änderungssätze berechnet. Nach diesem Fehler ist die Unit of
     * Work deshalb verworfen (clear()), der Request endet; der EntityManager ist nicht weiterzuverwenden.
     */
    private function stelleSicherDassNurDieseMaschineGeaendertIst(Maschine $maschine): void
    {
        $arbeitseinheit = $this->entityManager->getUnitOfWork();
        $this->entityManager->persist($maschine);
        $arbeitseinheit->computeChangeSets();

        $geaendert = [
            ...$arbeitseinheit->getScheduledEntityInsertions(),
            ...$arbeitseinheit->getScheduledEntityUpdates(),
            ...$arbeitseinheit->getScheduledEntityDeletions(),
        ];
        foreach ($geaendert as $entitaet) {
            if ($entitaet !== $maschine) {
                $this->entityManager->clear();
                throw new \LogicException(sprintf('Pro Speichern darf nur eine Maschine geändert sein, aber auch %s hat ungespeicherte Änderungen.', $entitaet::class));
            }
        }
    }

    /**
     * Doctrine schreibt kein UPDATE, wenn sich kein gemapptes Feld geändert hat, und prüft dann auch keine Version.
     * Der Vertrag "Konflikt seit dem Laden" soll aber auch dann gelten, wenn nur ein Verlaufsereignis entsteht oder
     * der Endzustand dem gespeicherten gleicht. Darum prüft und erhöht dieses UPDATE die Version in einem Schritt.
     * Die neue Version steht danach in der Entität und in den Originaldaten der Unit of Work (refresh() geht nicht,
     * die Felder sind readonly); so erkennt ein weiteres Speichern derselben Maschine keinen falschen Konflikt.
     */
    private function pruefeUndErhoeheVersion(Maschine $maschine): void
    {
        $metadaten = $this->entityManager->getClassMetadata(Maschine::class);
        $alteVersion = $metadaten->getFieldValue($maschine, 'version');
        $betroffen = $this->entityManager->getConnection()->executeStatement(
            sprintf('UPDATE %s SET version = version + 1 WHERE kennung = :kennung AND version = :version', $metadaten->getTableName()),
            ['kennung' => $maschine->kennung()->wert, 'version' => $alteVersion],
        );
        if ($betroffen === 0) {
            throw GleichzeitigGeaendert::bei($maschine->kennung());
        }
        $metadaten->setFieldValue($maschine, 'version', $alteVersion + 1);
        $this->entityManager->getUnitOfWork()->setOriginalEntityProperty(spl_object_id($maschine), 'version', $alteVersion + 1);
    }
}
