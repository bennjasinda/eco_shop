<?php
namespace App\Form;

use Symfony\Component\Form\AbstractType;
use Symfony\Component\Form\Extension\Core\Type\PasswordType;
use Symfony\Component\Form\Extension\Core\Type\SubmitType;
use Symfony\Component\Form\Extension\Core\Type\TextType;
use Symfony\Component\Form\FormBuilderInterface;

class LoginFormType extends AbstractType
{
    public function buildForm(FormBuilderInterface $builder, array $options)
    {
        $builder
            ->add('_username', TextType::class, [
                'label' => 'Email',
                'attr' => ['autocomplete' => 'email']
            ])
            ->add('_password', PasswordType::class, [
                'label' => 'Password',
                'attr' => ['autocomplete' => 'current-password']
            ])
            ->add('submit', SubmitType::class, [
                'label' => 'Login'
            ]);
    }
}
