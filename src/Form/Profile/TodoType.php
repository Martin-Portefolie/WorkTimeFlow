<?php

namespace App\Form\Profile;

use App\Entity\Project;
use App\Entity\Todo;
use App\Enum\TodoStatus;
use Symfony\Bridge\Doctrine\Form\Type\EntityType;
use Symfony\Component\Form\AbstractType;
use Symfony\Component\Form\Extension\Core\Type\ChoiceType;
use Symfony\Component\Form\Extension\Core\Type\DateType;
use Symfony\Component\Form\Extension\Core\Type\SubmitType;
use Symfony\Component\Form\Extension\Core\Type\TextType;
use Symfony\Component\Form\FormBuilderInterface;
use Symfony\Component\OptionsResolver\OptionsResolver;
use Symfony\Component\Validator\Constraints as Assert;

class TodoType extends AbstractType
{
    public function buildForm(FormBuilderInterface $builder, array $options): void
    {
        $builder
            ->add('name', TextType::class, [
                'constraints' => [new Assert\NotBlank(), new Assert\Length(max: 255)],
                'label' => 'Todo Name',
                'attr' => ['class' => 'form-control'],
            ])
            ->add('project', EntityType::class, [
                'class' => Project::class,
                'choice_label' => 'name',
                'label' => 'Select Project',
                'attr' => ['class' => 'form-control'],
            ])
            ->add('dateStart', DateType::class, [
                'constraints' => [new Assert\NotNull()],
                'widget' => 'single_text',
                'label' => 'Start Date',
                'attr' => ['class' => 'form-control'],
            ])
            ->add('dateEnd', DateType::class, [
                'constraints' => [new Assert\NotNull(), new Assert\GreaterThanOrEqual(propertyPath: 'parent.data.dateStart')],
                'widget' => 'single_text',
                'label' => 'End Date',
                'attr' => ['class' => 'form-control'],
            ])
            ->add('status', ChoiceType::class, [
                'choices' => [TodoStatus::BACKLOG, TodoStatus::PENDING, TodoStatus::IN_PROGRESS],
                'choice_label' => static fn (TodoStatus $status) => 'project.todo_status.'.$status->value,
                'label' => 'Status',
                'attr' => ['class' => 'form-control'],
            ])
            ->add('save', SubmitType::class, [
                'label' => 'Create Todo',
                'attr' => ['class' => 'btn btn-primary'],
            ]);

        if ($options['backlog']) {
            $builder->remove('project')->remove('status')->remove('dateStart')->remove('dateEnd');
        }
    }

    public function configureOptions(OptionsResolver $resolver): void
    {
        $resolver->setDefaults([
            'data_class' => Todo::class,
            'backlog' => false,
        ]);
    }
}
