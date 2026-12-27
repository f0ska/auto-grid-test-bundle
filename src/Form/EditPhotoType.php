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
use Symfony\Component\Routing\Generator\UrlGeneratorInterface;
use Symfony\UX\Cropperjs\Factory\CropperInterface;
use Symfony\UX\Cropperjs\Form\CropperType;
use Symfony\UX\Cropperjs\Model\Crop;

/**
 * AutoGrid adds the other fields of the entity to the form.
 */
final class EditPhotoType extends AbstractType
{
    public function __construct(
        private readonly CropperInterface $cropper,
        private readonly UrlGeneratorInterface $urlGenerator
    ) {
    }

    public function buildForm(FormBuilderInterface $builder, array $options): void
    {
        /** @var ContestPhoto $entry */
        $entry = $options['data'];

        $builder->add('crop', CropperType::class, [
            'mapped' => false,
            'label' => 'Crop the photo',
            'data' => $this->cropper->createCrop('data:image/jpeg;base64,' . base64_encode((string) $entry->getPhoto())),
            'public_url' => $this->urlGenerator->generate('auto_grid_test_photo_contest_photo', ['id' => $entry->getId()]),
            // Selects the whole photo at first and keeps the area inside it.
            'cropper_options' => ['autoCropArea' => 1, 'viewMode' => 1, 'zoomable' => false],
        ]);
        $builder->addEventListener(FormEvents::POST_SUBMIT, $this->cropPhoto(...));
    }

    private function cropPhoto(PostSubmitEvent $event): void
    {
        /** @var ContestPhoto $entry */
        $entry = $event->getData();
        /** @var Crop|null $crop */
        $crop = $event->getForm()->get('crop')->getData();
        if ($crop === null || !$this->isPartSelected($crop, $entry)) {
            return;
        }

        try {
            $entry->setPhoto($crop->getCroppedImage(quality: 90));
        } catch (Exception) {
            $event->getForm()->addError(new FormError('This part of the photo cannot be cut out.'));
        }
    }

    private function isPartSelected(Crop $crop, ContestPhoto $entry): bool
    {
        $area = json_decode($crop->getOptions(), true);
        [$width, $height] = (array) getimagesizefromstring((string) $entry->getPhoto());

        return isset($area['width'], $area['height'])
            && (round($area['width']) < $width || round($area['height']) < $height);
    }
}
