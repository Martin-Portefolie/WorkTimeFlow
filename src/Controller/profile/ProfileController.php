<?php

declare(strict_types=1);

namespace App\Controller\profile;

use App\Entity\Todo;
use App\Entity\User;
use App\Form\Profile\TodoDetailsType;
use App\Form\Profile\TodoType;
use App\Repository\TodoRepository;
use App\Service\Profile\ProfileWorkspace;
use App\Service\Profile\TodoCreationService;
use App\Service\Profile\TodoStatusService;
use Symfony\Bundle\FrameworkBundle\Controller\AbstractController;
use Symfony\Component\Form\FormInterface;
use Symfony\Component\HttpFoundation\Request;
use Symfony\Component\HttpFoundation\Response;
use Symfony\Component\Routing\Attribute\Route;

final class ProfileController extends AbstractController
{
    // GUI · Open the signed-in user's workspace with local terminal controls.
    #[Route('/profile/', name: 'profile_home', methods: ['GET'])]
    public function index(ProfileWorkspace $workspace): Response
    {
        $this->denyAccessUnlessGranted('ROLE_USER');

        $user = $this->getUser();
        if (!$user instanceof User) {
            throw $this->createAccessDeniedException();
        }

        return $this->render('profile/index.html.twig', [
            'newTodoForm' => $this->backlogForm()->createView(),
        ] + $workspace->forUser($user));
    }

    // GUI · Refresh the weekly table after taking or handing off work on the board.
    #[Route('/profile/time/panel', name: 'profile_time_panel', methods: ['GET'])]
    public function timePanel(Request $request, ProfileWorkspace $workspace): Response
    {
        $this->denyAccessUnlessGranted('ROLE_USER');
        $user = $this->getUser();
        if (!$user instanceof User) {
            throw $this->createAccessDeniedException();
        }

        $value = $request->query->getString('date');
        $date = $value === '' ? null : \DateTimeImmutable::createFromFormat('!Y-m-d', $value);
        if ($date === false || ($date && $date->format('Y-m-d') !== $value)) {
            return $this->json(['error' => 'invalid_date'], Response::HTTP_BAD_REQUEST);
        }

        return $this->render('gui/profile/_time.html.twig', $workspace->timeWeek($user, $date))
            ->setPrivate()->setMaxAge(0);
    }

    // GUI · New Todo submits from the selected project without leaving the board.
    #[Route('/profile/todos/new', name: 'profile_todo_create', methods: ['POST'])]
    public function createTodo(Request $request, TodoCreationService $service): Response
    {
        $this->denyAccessUnlessGranted('ROLE_USER');
        $user = $this->getUser();
        if (!$user instanceof User) {
            throw $this->createAccessDeniedException();
        }

        $form = $this->backlogForm();
        $form->handleRequest($request);
        if (!$form->isSubmitted() || !$form->isValid()) {
            return $this->render('gui/profile/_new_todo.html.twig', [
                'form' => $form->createView(),
            ], new Response(status: Response::HTTP_UNPROCESSABLE_ENTITY));
        }

        $todo = $form->getData();
        if (!$service->addToBacklog($user, $request->request->getInt('projectId'), $todo)) {
            return $this->json(['error' => 'forbidden'], Response::HTTP_FORBIDDEN);
        }

        // The board inserts the saved card with its generated ID.
        return $this->render('gui/profile/_created_todo.html.twig', [
            'todo' => $todo,
            'board' => array_fill_keys(ProfileWorkspace::COLUMNS, []),
        ], new Response(status: Response::HTTP_CREATED));
    }

    private function backlogForm(): FormInterface
    {
        return $this->createForm(TodoType::class, new Todo(), [
            'action' => $this->generateUrl('profile_todo_create'),
            'backlog' => true,
            'csrf_token_id' => 'profile_create_todo',
        ]);
    }

    // GUI · Open the card title in a dialog without leaving the selected project.
    #[Route('/profile/todos/{id}/details', name: 'profile_todo_details', requirements: ['id' => '\d+'], methods: ['GET'])]
    public function todoDetails(int $id, TodoRepository $todos): Response
    {
        $this->denyAccessUnlessGranted('ROLE_USER');
        $user = $this->getUser();
        if (!$user instanceof User) {
            throw $this->createAccessDeniedException();
        }
        $todo = $todos->findAccessibleById($user, $id);
        if (!$todo) {
            throw $this->createNotFoundException();
        }

        $form = $this->createForm(TodoDetailsType::class, null, [
            'csrf_token_id' => 'todo_details_'.$id,
        ]);

        return $this->render('gui/profile/_todo_details.html.twig', [
            'todo' => $todo,
            'form' => $form->createView(),
        ])->setPrivate()->setMaxAge(0);
    }

    // GUI · Refresh shared card state while the board is open.
    #[Route('/profile/todos/state', name: 'profile_todo_state', methods: ['GET'])]
    public function todoState(ProfileWorkspace $workspace): Response
    {
        $this->denyAccessUnlessGranted('ROLE_USER');
        $user = $this->getUser();
        if (!$user instanceof User) {
            throw $this->createAccessDeniedException();
        }

        return $this->json($workspace->states($user))->setPrivate()->setMaxAge(0);
    }

    // GUI · Both the board and the existing status form use the same permission check.
    #[Route('/todo/update-status/{id}', name: 'update_todo_status', requirements: ['id' => '\d+'], methods: ['POST'])]
    public function updateTodoStatus(int $id, Request $request, TodoStatusService $service): Response
    {
        $this->denyAccessUnlessGranted('ROLE_USER');
        $user = $this->getUser();
        if (!$user instanceof User || !$this->isCsrfTokenValid('todo_status_'.$id, $request->request->get('_token'))) {
            return $this->json(['error' => 'forbidden'], Response::HTTP_FORBIDDEN);
        }

        try {
            $todo = $service->change($user, $id, $request->request->getString('status'));
        } catch (\DomainException $exception) {
            return $this->json(['error' => $exception->getMessage()], Response::HTTP_CONFLICT);
        } catch (\InvalidArgumentException) {
            return $this->json(['error' => 'invalid_status'], Response::HTTP_BAD_REQUEST);
        }
        if ($todo === null) {
            return $this->json(['error' => 'forbidden'], Response::HTTP_FORBIDDEN);
        }

        return $request->isXmlHttpRequest()
            ? $this->json(ProfileWorkspace::cardState($todo, $user))
            : $this->redirectToRoute('app_status');
    }
}
