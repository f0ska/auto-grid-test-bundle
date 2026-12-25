<?php
/*
 * This file is part of the F0ska/AutoGridTest package.
 *
 * (c) Victor Shvets
 *
 * For the full copyright and license information, please view the LICENSE
 * file that was distributed with this source code.
 */

declare(strict_types=1);

namespace F0ska\AutoGridTestBundle\Tests\Functional;

use Doctrine\ORM\EntityManagerInterface;
use F0ska\AutoGridTestBundle\Entity\ContestPhoto;
use PHPUnit\Framework\Attributes\DataProvider;
use Symfony\Bundle\FrameworkBundle\KernelBrowser;
use Symfony\Bundle\FrameworkBundle\Test\WebTestCase;
use Symfony\Component\HttpFoundation\File\UploadedFile;

/**
 * Upload and cropping of a photo, and its moderation.
 */
class PhotoContestPageTest extends WebTestCase
{
    private const string SUBMISSION = '/auto-grid-bootstrap/photo-contest/submission';

    private KernelBrowser $client;

    /** @var list<string> */
    private array $files = [];

    protected function setUp(): void
    {
        $this->client = static::createClient();
    }

    protected function tearDown(): void
    {
        array_map(unlink(...), $this->files);
        parent::tearDown();
    }

    public function testPhotoIsStoredUprightAndBoundedAndThenEdited(): void
    {
        // The camera was held upright: the picture has to be turned by 90 degrees.
        $exif = "Exif\0\0MM\0*\0\0\0\x08\0\x01\x01\x12\0\x03\0\0\0\x01\0\x06\0\0\0\0\0\0";
        $jpeg = $this->createJpeg(2400, 1200);
        $title = $this->send(substr($jpeg, 0, 2) . "\xFF\xE1" . pack('n', strlen($exif) + 2) . $exif . substr($jpeg, 2));

        $entry = $this->findEntry($title);
        $this->assertNotNull($entry);
        $this->assertSame([800, 1600, 'image/jpeg'], $this->describe($entry));
        $this->assertSame(ContestPhoto::PENDING, $entry->getStatus());

        $crawler = $this->client->followRedirect();
        $this->assertCount(1, $crawler->filter('input[name="form-submission[crop][options]"]'));
        $this->assertCount(0, $crawler->filter('[name="form-submission[status]"]'));

        $crawler = $this->client->request('GET', self::SUBMISSION);
        $this->assertSame('Ada Berg', $crawler->filter('[name="form-submission[participant]"]')->attr('value'));
    }

    #[DataProvider('unusableFiles')]
    public function testUnusableFileIsFormErrorAndNothingIsSaved(string $content, string $message): void
    {
        $title = $this->send($content);

        $this->assertResponseIsSuccessful();
        $this->assertSelectorTextContains('.invalid-feedback', $message);
        $this->assertNull($this->findEntry($title));
    }

    public static function unusableFiles(): iterable
    {
        $png = static fn(int $width, int $height): string => "\x89PNG\r\n\x1A\n\0\0\0\rIHDR"
            . pack('NN', $width, $height) . "\x08\x02\0\0\0" . pack('N', 0);

        yield 'damaged picture' => [$png(60, 40), 'This file cannot be read as a picture.'];
        yield 'too many pixels' => [$png(9000, 9000), 'too many pixels'];
        yield 'text' => ['This is no picture.', 'The mime type of the file is invalid'];
    }

    /**
     * @param array{int, int} $size Expected size of the picture.
     */
    #[DataProvider('crops')]
    public function testCropReplacesPictureOrKeepsIt(?string $options, array $size, bool $isKept, ?string $error = null): void
    {
        $photo = $this->createJpeg(600, 400);
        $entry = $this->createEntry($photo);
        $crawler = $this->client->request('GET', self::SUBMISSION . '?' . http_build_query([
            'agId' => 'submission',
            'agAction' => 'edit',
            'agParams' => ['id' => $entry->getId()],
        ]));
        $this->client->submit($crawler->filter('form#form-submission')->form(), array_filter([
            'form-submission[crop][options]' => $options,
        ], is_string(...)));

        if ($error === null) {
            $this->assertStringContainsString(
                'agAction=view',
                (string) $this->client->getResponse()->headers->get('Location')
            );
        } else {
            $this->assertSelectorTextContains('.alert-danger, .invalid-feedback', $error);
        }
        $entry = $this->findEntry((string) $entry->getTitle());
        $this->assertSame([...$size, 'image/jpeg'], $this->describe($entry));
        $this->assertSame($isKept, $entry->getPhoto() === $photo);
    }

    public static function crops(): iterable
    {
        yield 'part' => ['{"x":50,"y":20,"width":300,"height":200,"rotate":0}', [300, 200], false];
        yield 'whole picture' => ['{"x":0,"y":0,"width":600,"height":400.0002,"rotate":0}', [600, 400], true];
        yield 'form without the cropper' => [null, [600, 400], true];
        yield 'no value' => ['', [600, 400], true, 'not valid'];
        yield 'nothing to cut out' => ['{"x":50,"y":20,"width":0.2,"height":200}', [600, 400], true, 'cannot be cut out'];
    }

    public function testModerationOpensOnPendingPhotosAndNotesTheDecision(): void
    {
        $entry = $this->createEntry($this->createJpeg(60, 40));
        $crawler = $this->client->request('GET', '/auto-grid-bootstrap/photo-contest');
        $this->assertSame(
            'pending',
            $crawler->filter('form[name="filter-status-moderation"] option[selected]')->attr('value')
        );
        $this->assertCount(0, $crawler->filter('a[href*="agAction=create"]'));

        $crawler = $this->client->request('GET', '/auto-grid-bootstrap/photo-contest?' . http_build_query([
            'agId' => 'moderation',
            'agAction' => 'edit',
            'agParams' => ['id' => $entry->getId()],
        ]));
        $this->client->submit($crawler->filter('form#form-moderation')->form(), [
            'form-moderation[status]' => ContestPhoto::APPROVED,
            'form-moderation[crop][options]' => '{}',
        ]);

        $entry = $this->findEntry((string) $entry->getTitle());
        $this->assertSame(ContestPhoto::APPROVED, $entry?->getStatus());
        $this->assertNotNull($entry->getModeratedAt());
    }

    /**
     * @return string Title of the entry.
     */
    private function send(string $content): string
    {
        $this->files[] = $file = (string) tempnam(sys_get_temp_dir(), 'photo');
        file_put_contents($file, $content);
        $title = 'Photo ' . bin2hex(random_bytes(6));

        $form = $this->client->request('GET', self::SUBMISSION)->filter('form#form-submission')->form();
        $values = $form->getPhpValues();
        $values['form-submission'] = [
            'title' => $title,
            'participant' => 'Ada Berg',
            'categories' => ['city', 'night'],
        ] + ($values['form-submission'] ?? []);
        $upload = new UploadedFile($file, 'photo.jpg', test: true);
        $this->client->request('POST', $form->getUri(), $values, ['form-submission' => ['photo' => $upload]]);

        return $title;
    }

    private function createEntry(string $photo): ContestPhoto
    {
        $entry = (new ContestPhoto())
            ->setPhoto($photo)
            ->setTitle('Photo ' . bin2hex(random_bytes(6)))
            ->setParticipant('Ada Berg')
            ->setCategories(['city']);
        $entityManager = self::getContainer()->get(EntityManagerInterface::class);
        $entityManager->persist($entry);
        $entityManager->flush();

        return $entry;
    }

    private function findEntry(string $title): ?ContestPhoto
    {
        $entityManager = self::getContainer()->get(EntityManagerInterface::class);
        $entityManager->clear();

        return $entityManager->getRepository(ContestPhoto::class)->findOneBy(['title' => $title]);
    }

    /**
     * @return array{int, int, string} Width, height and type of the stored picture.
     */
    private function describe(ContestPhoto $entry): array
    {
        $size = (array) getimagesizefromstring((string) $entry->getPhoto());

        return [$size[0], $size[1], $size['mime']];
    }

    private function createJpeg(int $width, int $height): string
    {
        ob_start();
        imagejpeg(imagecreatetruecolor($width, $height));

        return (string) ob_get_clean();
    }
}
