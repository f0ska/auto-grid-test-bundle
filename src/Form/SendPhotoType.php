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

namespace F0ska\AutoGridTestBundle\Form;

use Exception;
use F0ska\AutoGridTestBundle\Entity\ContestPhoto;
use Symfony\Component\Form\AbstractType;
use Symfony\Component\Form\Event\PostSubmitEvent;
use Symfony\Component\Form\FormBuilderInterface;
use Symfony\Component\Form\FormError;
use Symfony\Component\Form\FormEvents;
use Symfony\Component\Validator\Constraints\Image;
use Symfony\Component\Validator\Constraints\NotNull;
use Symfony\UX\Cropperjs\Factory\CropperInterface;
use Symfony\UX\Dropzone\Form\DropzoneType;

/**
 * AutoGrid adds the other fields of the entity to the form.
 */
final class SendPhotoType extends AbstractType
{
    private const array MIME_TYPES = ['image/jpeg', 'image/png', 'image/webp'];

    public function __construct(private readonly CropperInterface $cropper)
    {
    }

    public function buildForm(FormBuilderInterface $builder, array $options): void
    {
        $builder->add('photo', DropzoneType::class, [
            'mapped' => false,
            'placeholder' => 'Drop your photo here or click to choose it',
            'help' => 'JPEG, PNG or WebP, up to 8 MB and 12 megapixels',
            'attr' => ['accept' => implode(',', self::MIME_TYPES)],
            'constraints' => [
                new NotNull(message: 'Add a photo.'),
                new Image(maxSize: '8M', mimeTypes: self::MIME_TYPES, maxPixels: 12_500_000),
            ],
        ]);
        // The constraints are checked at the priority 0; a photo beyond the limits must not be decoded.
        $builder->addEventListener(FormEvents::POST_SUBMIT, $this->storePhoto(...), -10);
    }

    private function storePhoto(PostSubmitEvent $event): void
    {
        /** @var ContestPhoto $entry */
        $entry = $event->getData();
        $field = $event->getForm()->get('photo');
        if (!$field->isValid()) {
            return;
        }

        try {
            // Turns the photo upright, as its EXIF data says, and makes it a JPEG.
            $entry->setPhoto($this->cropper->createCrop($field->getData()->getPathname())->getCroppedThumbnail(1600, 1600));
        } catch (Exception) {
            $field->addError(new FormError('This file cannot be read as a picture.'));
        }
    }
}
