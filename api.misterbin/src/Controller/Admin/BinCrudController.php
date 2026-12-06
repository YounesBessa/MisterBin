<?php

namespace App\Controller\Admin;

use App\Entity\Bin;
use EasyCorp\Bundle\EasyAdminBundle\Config\Action;
use EasyCorp\Bundle\EasyAdminBundle\Config\Actions;
use EasyCorp\Bundle\EasyAdminBundle\Config\Crud;
use EasyCorp\Bundle\EasyAdminBundle\Controller\AbstractCrudController;
use EasyCorp\Bundle\EasyAdminBundle\Field\BooleanField;
use EasyCorp\Bundle\EasyAdminBundle\Field\IdField;
use EasyCorp\Bundle\EasyAdminBundle\Field\NumberField;
use EasyCorp\Bundle\EasyAdminBundle\Field\TextareaField;
use EasyCorp\Bundle\EasyAdminBundle\Field\TextField;
use Symfony\Component\Security\Http\Attribute\IsGranted;

#[IsGranted('ROLE_ADMIN')]
class BinCrudController extends AbstractCrudController
{
    public static function getEntityFqcn(): string
    {
        return Bin::class;
    }

    public function configureCrud(Crud $crud): Crud
    {
        return $crud
            ->setEntityLabelInSingular('Benne')
            ->setEntityLabelInPlural('Bennes à verre')
            ->setSearchFields(['adress', 'Name'])
            ->setDefaultSort(['id' => 'ASC'])
            ->setPaginatorPageSize(20);
    }

    public function configureActions(Actions $actions): Actions
    {
        // POST /updateBin with a CSRF token (see templates/admin/update_bin_action.html.twig).
        $updateBin = Action::new('updateBin', 'Synchroniser avec l\'open data', 'fas fa-rotate')
            ->linkToRoute('updateBin')
            ->renderAsForm()
            ->setTemplatePath('admin/update_bin_action.html.twig')
            ->createAsGlobalAction();

        return $actions->add(Crud::PAGE_INDEX, $updateBin);
    }

    public function configureFields(string $pageName): iterable
    {
        // lat/lon keep 8 decimals: with the default number field (3 decimals) saving the edit
        // form rounded the coordinates.
        return [
            IdField::new('id')->hideOnForm(),
            TextareaField::new('adress', 'Adresse')->renderAsHtml(false),
            NumberField::new('lat', 'Latitude')->setNumDecimals(8),
            NumberField::new('lon', 'Longitude')->setNumDecimals(8),
            TextField::new('Name', 'Identifiant')
                ->setHelp('Pour une benne importée : son identifiant open data (id_cav).')
                ->hideOnIndex(),
            BooleanField::new('imported', 'Open data')
                ->renderAsSwitch(false)
                ->hideOnForm()
                ->setHelp('Les bennes importées sont mises à jour ou supprimées par la synchronisation ; celles ajoutées à la main ne sont jamais touchées.'),
        ];
    }
}
